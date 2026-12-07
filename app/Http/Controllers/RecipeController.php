<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Models\Product;
use App\Models\Recipe;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Bill of materials: what one batch of a product needs, and how many pieces it yields. */
class RecipeController extends Controller
{
    public function edit(Product $product)
    {
        return view('products.recipe', [
            'product' => $product,
            'recipe' => $product->recipe?->load('items.material') ?? new Recipe(['yield_qty' => 100]),
            'materials' => Material::where('is_active', true)->orderBy('name')->get(),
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
        ]);

        DB::transaction(function () use ($product, $data) {
            $recipe = Recipe::updateOrCreate(['product_id' => $product->id], ['yield_qty' => $data['yield_qty'], 'notes' => $data['notes'] ?? null]);
            $recipe->items()->delete();
            foreach ($data['items'] as $item) {
                if (! empty($item['material_id']) && ! empty($item['qty']) && Material::whereKey($item['material_id'])->exists()) {
                    $recipe->items()->create(['material_id' => $item['material_id'], 'qty' => $item['qty']]);
                }
            }
        });

        return redirect()->route('products.index')->with('success', __('Recipe saved.'));
    }
}
