<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index()
    {
        return view('admin.plans', ['plans' => Plan::orderBy('monthly_price')->get()]);
    }

    public function store(Request $request)
    {
        Plan::create($this->validated($request));

        return back()->with('success', __('Saved.'));
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update($this->validated($request));

        return back()->with('success', __('Saved.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'max_stations' => ['nullable', 'integer', 'min:1'],
            'max_users' => ['nullable', 'integer', 'min:1'],
            'monthly_price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
