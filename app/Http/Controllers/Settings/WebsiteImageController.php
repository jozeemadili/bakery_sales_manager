<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\TenantImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Pictures shown on the bakery's public single-page website. */
class WebsiteImageController extends Controller
{
    public function index(Request $request)
    {
        $tenant = $request->user()->tenant->load('images');

        return view('settings.website-images', [
            'tenant' => $tenant,
            'sections' => TenantImage::SECTIONS,
        ]);
    }

    public function store(Request $request)
    {
        $tenant = $request->user()->tenant;

        $data = $request->validate([
            'section' => ['required', Rule::in(array_keys(TenantImage::SECTIONS))],
            'images' => ['required', 'array', 'max:10'],
            'images.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'title' => ['nullable', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'string', 'max:40'],
        ]);

        $sort = (int) $tenant->images()->where('section', $data['section'])->max('sort');
        foreach ($request->file('images') as $file) {
            $tenant->images()->create([
                'section' => $data['section'],
                'path' => $file->store("tenants/{$tenant->id}/website", 'public'),
                'title' => $data['title'] ?? null,
                'caption' => $data['caption'] ?? null,
                'price' => $data['price'] ?? null,
                'sort' => ++$sort,
            ]);
        }

        return back()->with('success', __('Images uploaded.'));
    }

    public function update(Request $request, TenantImage $image)
    {
        $this->authorizeImage($request, $image);

        $image->update($request->validate([
            'section' => ['required', Rule::in(array_keys(TenantImage::SECTIONS))],
            'title' => ['nullable', 'string', 'max:120'],
            'caption' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'string', 'max:40'],
            'sort' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]));

        return back()->with('success', __('Image updated.'));
    }

    public function destroy(Request $request, TenantImage $image)
    {
        $this->authorizeImage($request, $image);

        Storage::disk('public')->delete($image->path);
        $image->delete();

        return back()->with('success', __('Image deleted.'));
    }

    private function authorizeImage(Request $request, TenantImage $image): void
    {
        abort_unless($image->tenant_id === $request->user()->tenant_id, 404);
    }
}
