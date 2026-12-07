<?php

namespace App\Http\Controllers;

use App\Models\Tenant;

class WebsiteController extends Controller
{
    /** Platform home page (the SaaS itself). */
    public function home()
    {
        return view('platform.home', [
            'bakeries' => Tenant::where('website_enabled', true)->whereIn('status', ['trial', 'active'])->latest()->take(6)->get(),
        ]);
    }

    /** Single-page public website of one bakery. */
    public function show(Tenant $tenant)
    {
        abort_unless($tenant->website_enabled && $tenant->status !== 'suspended', 404);

        $tenant->load('images');

        return view('website.show', ['tenant' => $tenant]);
    }
}
