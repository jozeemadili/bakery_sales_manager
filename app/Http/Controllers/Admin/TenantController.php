<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Platform (SaaS owner) view of every subscribed bakery. */
class TenantController extends Controller
{
    public function index(Request $request)
    {
        $tenants = Tenant::withCount('users')
            ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.tenants', ['tenants' => $tenants]);
    }

    public function update(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['trial', 'active', 'suspended'])],
            'trial_ends_at' => ['nullable', 'date'],
        ]);

        $tenant->update($data);

        return back()->with('success', "{$tenant->name}: status imebadilishwa kuwa {$data['status']}.");
    }
}
