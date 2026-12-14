<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Product;
use App\Models\ProductionBatch;
use App\Models\StockMovement;
use App\Services\Reference;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * A day's production: materials used (inputs) and pieces made (outputs).
 * The material cost is shared across outputs by their recipe cost (or by quantity when there is no recipe).
 */
class ProductionBatchController extends Controller
{
    public function index()
    {
        return view('batches.index', ['batches' => ProductionBatch::with(['user', 'outputs.product'])->latest('date')->latest('id')->paginate(25)]);
    }

    public function create()
    {
        $products = Product::where('is_active', true)->with('recipe.items.material')->orderBy('name')->get();

        return view('batches.create', [
            'materials' => Material::where('is_active', true)->with('units')->orderBy('name')->get(),
            'products' => $products,
            'recipes' => $products->filter->recipe->mapWithKeys(fn ($p) => [$p->id => [
                'yield' => $p->recipe->yield_qty,
                'items' => $p->recipe->items->map(fn ($i) => ['material_id' => $i->material_id, 'qty' => $i->qty])->values(),
            ]]),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
            'inputs' => ['required', 'array', 'min:1'],
            'inputs.*.material_id' => ['required', 'integer', 'distinct'],
            'inputs.*.qty' => ['required', 'numeric', 'gt:0'],
            'inputs.*.unit' => ['nullable', 'string', 'max:40'],
            'outputs' => ['required', 'array', 'min:1'],
            'outputs.*.product_id' => ['required', 'integer', 'distinct'],
            'outputs.*.qty' => ['required', 'numeric', 'gt:0'],
            'outputs.*.waste_qty' => ['nullable', 'numeric', 'min:0'],
        ]);

        $batch = DB::transaction(function () use ($data, $request, $stock) {
            $batch = ProductionBatch::create([
                'reference' => Reference::next(ProductionBatch::class, 'BAT'),
                'date' => $data['date'],
                'notes' => $data['notes'] ?? null,
                'user_id' => $request->user()->id,
            ]);

            // Expected material use from recipes, for the variance column.
            $expected = [];
            $products = Product::with('recipe.items.material')->whereIn('id', collect($data['outputs'])->pluck('product_id'))->get()->keyBy('id');
            foreach ($data['outputs'] as $i => $out) {
                $product = $products->get($out['product_id']) ?? throw ValidationException::withMessages(["outputs.$i.product_id" => __('Unknown product.')]);
                if ($recipe = $product->recipe) {
                    $made = $out['qty'] + ($out['waste_qty'] ?? 0);
                    foreach ($recipe->items as $ri) {
                        $expected[$ri->material_id] = ($expected[$ri->material_id] ?? 0) + $ri->qty * $made / $recipe->yield_qty;
                    }
                }
            }

            $totalCost = 0;
            foreach ($data['inputs'] as $i => $in) {
                $material = Material::with('units')->find($in['material_id']) ?? throw ValidationException::withMessages(["inputs.$i.material_id" => __('Unknown material.')]);
                $factor = $material->factorFor($in['unit'] ?? null) ?? throw ValidationException::withMessages(["inputs.$i.unit" => __('Unknown unit for :name.', ['name' => $material->name])]);
                $in['qty'] = round($in['qty'] * $factor, 3); // stored in the base unit
                $unitCost = $stock->materialOut($material, $in['qty'], $batch, 'production', $data['date']);
                $line = round($in['qty'] * $unitCost, 2);
                $batch->inputs()->create([
                    'material_id' => $material->id,
                    'qty' => $in['qty'],
                    'expected_qty' => isset($expected[$material->id]) ? round($expected[$material->id], 3) : null,
                    'unit_cost' => $unitCost,
                    'line_cost' => $line,
                ]);
                $totalCost += $line;
            }

            // Share the cost: weight = pieces made x recipe cost per piece (or pieces made when no recipe).
            $weights = [];
            foreach ($data['outputs'] as $out) {
                $product = $products->get($out['product_id']);
                $made = $out['qty'] + ($out['waste_qty'] ?? 0);
                $perPiece = $product->recipe ? max($product->recipe->unitCost(), 0.0001) : 1;
                $weights[$product->id] = $made * $perPiece;
            }
            $weightSum = array_sum($weights) ?: 1;

            foreach ($data['outputs'] as $out) {
                $product = $products->get($out['product_id']);
                $share = $totalCost * $weights[$product->id] / $weightSum;
                $unitCost = $share / $out['qty']; // waste is carried by the good pieces
                $batch->outputs()->create([
                    'product_id' => $product->id,
                    'qty' => $out['qty'],
                    'waste_qty' => $out['waste_qty'] ?? 0,
                    'unit_cost' => $unitCost,
                    'total_cost' => round($share, 2),
                ]);
                $stock->kitchenIn($product, $out['qty'], $unitCost, $batch, 'production', $data['date']);
            }

            $batch->update(['total_cost' => $totalCost]);

            return $batch;
        });

        return redirect()->route('batches.show', $batch)->with('success', __('Production recorded.'));
    }

    public function show(ProductionBatch $batch)
    {
        return view('batches.show', ['batch' => $batch->load(['inputs.material', 'outputs.product', 'user'])]);
    }

    /** Finished goods waiting in the kitchen store. */
    public function kitchen()
    {
        return view('batches.kitchen', [
            'products' => Product::where('is_active', true)->orderBy('name')->get(),
            'movements' => StockMovement::where('location', 'kitchen')->latest('id')->take(30)->get(),
            'names' => Product::pluck('name', 'id'),
        ]);
    }
}
