<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Product;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Bill of materials: what one batch of a product needs, and how many pieces it yields. */
class RecipeController extends Controller
{
    public function edit(Product $product)
    {
        return view('products.recipe', [
            'product' => $product,
            'recipe' => $product->recipe?->load('items.material') ?? new Recipe(['yield_qty' => 100]),
            'materials' => Material::where('is_active', true)->with('units')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate([
            'yield_qty' => ['required', 'numeric', 'gt:0'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.material_id' => ['nullable', 'integer'],
            'items.*.qty' => ['nullable', 'numeric', 'gt:0'],
            'items.*.unit' => ['nullable', 'string', 'max:40'],
        ]);

        // Quantities may be typed in g, ml or a pack; recipes keep them in the base unit.
        $materials = Material::with('units')->whereIn('id', collect($data['items'])->pluck('material_id')->filter())->get()->keyBy('id');
        foreach ($data['items'] as $i => $item) {
            if (! empty($item['material_id']) && ! empty($item['qty']) && ($m = $materials->get($item['material_id']))) {
                $factor = $m->factorFor($item['unit'] ?? null) ?? throw ValidationException::withMessages(["items.$i.unit" => __('Unknown unit for :name.', ['name' => $m->name])]);
                $data['items'][$i]['qty'] = round($item['qty'] * $factor, 3);
            }
        }

        DB::transaction(function () use ($product, $data, $materials) {
            $recipe = Recipe::updateOrCreate(['product_id' => $product->id], ['yield_qty' => $data['yield_qty'], 'notes' => $data['notes'] ?? null]);
            $recipe->items()->delete();
            foreach ($data['items'] as $item) {
                if (! empty($item['material_id']) && ! empty($item['qty']) && $materials->has($item['material_id'])) {
                    $recipe->items()->create(['material_id' => $item['material_id'], 'qty' => $item['qty']]);
                }
            }
        });

        return redirect()->route('products.index')->with('success', __('Recipe saved.'));
    }
}
