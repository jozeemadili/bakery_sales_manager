<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\MaterialReceipt;
use App\Models\Supplier;
use App\Services\Reference;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Goods received: flour by the bag, oil by the jerrycan, each with its price per unit. */
class MaterialReceiptController extends Controller
{
    public function index()
    {
        return view('receipts.index', ['receipts' => MaterialReceipt::with(['supplier', 'user'])->withCount('items')->latest('date')->latest('id')->paginate(25)]);
    }

    public function create()
    {
        return view('receipts.create', [
            'materials' => Material::where('is_active', true)->with('units')->orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'supplier_id' => ['nullable', 'integer'],
            'supplier_ref' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_id' => ['required', 'integer'],
            'items.*.unit' => ['required', 'string', 'max:40'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $receipt = DB::transaction(function () use ($data, $request, $stock) {
            $receipt = MaterialReceipt::create([
                'reference' => Reference::next(MaterialReceipt::class, 'GRN'),
                'date' => $data['date'],
                'supplier_id' => Supplier::whereKey($data['supplier_id'] ?? 0)->value('id'),
                'supplier_ref' => $data['supplier_ref'] ?? null,
                'notes' => $data['notes'] ?? null,
                'user_id' => $request->user()->id,
            ]);

            $total = 0;
            foreach ($data['items'] as $i => $row) {
                $material = Material::with('units')->find($row['material_id']);
                if (! $material) {
                    throw ValidationException::withMessages(["items.$i.material_id" => __('Unknown material.')]);
                }
                $unit = collect($material->unitOptions())->firstWhere('name', $row['unit']);
                if (! $unit) {
                    throw ValidationException::withMessages(["items.$i.unit" => __('Unknown unit for :item.', ['item' => $material->name])]);
                }
                $baseQty = $row['qty'] * $unit['factor'];
                $lineTotal = round($row['qty'] * $row['unit_price'], 2);
                $receipt->items()->create([
                    'material_id' => $material->id,
                    'unit_name' => $unit['name'],
                    'factor' => $unit['factor'],
                    'qty' => $row['qty'],
                    'unit_price' => $row['unit_price'],
                    'base_qty' => $baseQty,
                    'line_total' => $lineTotal,
                ]);
                $stock->materialIn($material, $baseQty, $baseQty > 0 ? $lineTotal / $baseQty : 0, $receipt, 'receipt', $data['date']);
                $total += $lineTotal;
            }
            $receipt->update(['total' => $total]);

            return $receipt;
        });

        return redirect()->route('receipts.show', $receipt)->with('success', __('Materials received.'));
    }

    public function show(MaterialReceipt $receipt)
    {
        return view('receipts.show', ['receipt' => $receipt->load(['items.material', 'supplier', 'user'])]);
    }
}
