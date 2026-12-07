<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Logo, colours, contact details and website text of the signed-in user's bakery. */
class BrandingController extends Controller
{
    public function edit(Request $request)
    {
        return view('settings.branding', ['tenant' => $request->user()->tenant]);
    }

    public function update(Request $request)
    {
        $tenant = $request->user()->tenant;

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:190'],
            'map_query' => ['nullable', 'string', 'max:190'],
            'opening_hours' => ['nullable', 'string', 'max:190'],
            'facebook' => ['nullable', 'url', 'max:190'],
            'instagram' => ['nullable', 'url', 'max:190'],
            'tiktok' => ['nullable', 'url', 'max:190'],
            'hero_title' => ['nullable', 'string', 'max:120'],
            'hero_subtitle' => ['nullable', 'string', 'max:400'],
            'about' => ['nullable', 'string', 'max:3000'],
            'website_enabled' => ['nullable', 'boolean'],
            'currency' => ['required', 'string', 'max:8'],
            'attendant_max_discount' => ['required', 'integer', 'min:0', 'max:100'],
            'receipt_footer' => ['nullable', 'string', 'max:190'],
            'default_locale' => ['required', 'in:en,sw'],
        ]);

        if ($request->hasFile('logo')) {
            if ($tenant->logo_path) {
                Storage::disk('public')->delete($tenant->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store("tenants/{$tenant->id}/logo", 'public');
        }
        unset($data['logo']);
        $data['website_enabled'] = $request->boolean('website_enabled');
        $data['primary_color'] = strtolower($data['primary_color']);
        $data['secondary_color'] = strtolower($data['secondary_color']);

        $tenant->update($data);

        return back()->with('success', __('Branding and contact details saved.'));
    }
}
