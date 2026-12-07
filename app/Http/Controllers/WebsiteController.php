<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Product;
use App\Models\Tenant;
use Illuminate\Http\Request;

class WebsiteController extends Controller
{
    /** Root: the bakery that owns this domain (or PRIMARY_TENANT), else the platform page. */
    public function home(Request $request)
    {
        $host = strtolower(preg_replace('/^www\./', '', $request->getHost()));
        $tenant = Tenant::where('domain', $host)->first()
            ?? (config('app.primary_tenant') ? Tenant::where('slug', config('app.primary_tenant'))->first() : null);

        if ($tenant && $tenant->website_enabled && $tenant->status !== 'suspended') {
            return $this->render($tenant);
        }

        return $this->platform();
    }

    public function platform()
    {
        return view('platform.home', [
            'plans' => Plan::where('is_active', true)->orderBy('monthly_price')->get(),
            'bakeries' => Tenant::where('website_enabled', true)->whereIn('status', ['trial', 'active'])->latest()->take(6)->get(),
        ]);
    }

    /** Single-page public website of one bakery. */
    public function show(Tenant $tenant)
    {
        abort_unless($tenant->website_enabled && $tenant->status !== 'suspended', 404);

        return $this->render($tenant);
    }

    private function render(Tenant $tenant)
    {
        $tenant->load('images');
        if (! session()->has('locale')) {
            app()->setLocale(in_array($tenant->default_locale, ['en', 'sw'], true) ? $tenant->default_locale : 'en');
        }

        $products = Product::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)->where('show_on_website', true)
            ->with(['category' => fn ($q) => $q->withoutGlobalScopes()])
            ->orderBy('name')->get();

        return view('website.show', ['tenant' => $tenant, 'products' => $products]);
    }
}
