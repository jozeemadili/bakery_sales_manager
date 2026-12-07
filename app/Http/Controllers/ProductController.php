<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index()
    {
        return view('products.index', [
            'products' => Product::with(['category', 'recipe'])->orderBy('name')->get(),
            'categories' => ProductCategory::orderBy('name')->get(),
        ]);
    }

    public function create()
    {
        return view('products.form', ['product' => new Product(['unit' => 'pcs', 'is_active' => true, 'show_on_website' => true]), 'categories' => ProductCategory::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $product = Product::create($this->validated($request));
        $this->saveImage($request, $product);

        return redirect()->route('products.index')->with('success', __('Product saved.'));
    }

    public function edit(Product $product)
    {
        return view('products.form', ['product' => $product, 'categories' => ProductCategory::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product)
    {
        $product->update($this->validated($request));
        $this->saveImage($request, $product);

        return redirect()->route('products.index')->with('success', __('Product saved.'));
    }

    public function storeCategory(Request $request)
    {
        ProductCategory::create($request->validate(['name' => ['required', 'string', 'max:80']]));

        return back()->with('success', __('Category saved.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category_id' => ['nullable', 'integer'],
            'unit' => ['required', 'string', 'max:20'],
            'default_price' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ]);
        $data['category_id'] = ProductCategory::whereKey($data['category_id'] ?? 0)->value('id');
        $data['is_active'] = $request->boolean('is_active');
        $data['show_on_website'] = $request->boolean('show_on_website');
        unset($data['image']);

        return $data;
    }

    private function saveImage(Request $request, Product $product): void
    {
        if (! $request->hasFile('image')) {
            return;
        }
        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->image_path = $request->file('image')->store("tenants/{$product->tenant_id}/products", 'public');
        $product->save();
    }
}
