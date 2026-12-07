<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $tenant = $request->user()->tenant->loadCount(['users', 'images']);

        return view('dashboard', ['tenant' => $tenant]);
    }
}
