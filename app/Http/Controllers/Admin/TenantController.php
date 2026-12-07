<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Platform (SaaS owner) view of every subscribed bakery. */
class TenantController extends Controller
{
    public function index(Request $request)
    {
        $tenants = Tenant::with('plan')->withCount('users')
            ->when($request->query('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.tenants', ['tenants' => $tenants, 'plans' => Plan::orderBy('monthly_price')->get()]);
    }

    public function update(Request $request, Tenant $tenant)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['trial', 'active', 'suspended'])],
            'trial_ends_at' => ['nullable', 'date'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'domain' => ['nullable', 'string', 'max:190', 'regex:/^[a-z0-9.-]+$/', Rule::unique('tenants', 'domain')->ignore($tenant->id)],
        ]);
        $data['domain'] = ($data['domain'] ?? null) ? strtolower(preg_replace('/^www\./', '', $data['domain'])) : null;

        $tenant->update($data);

        return back()->with('success', __(':name updated.', ['name' => $tenant->name]));
    }
}
