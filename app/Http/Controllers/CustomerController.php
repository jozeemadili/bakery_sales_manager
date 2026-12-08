<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $customers = Customer::withSum('invoices as invoiced', 'total')->withSum('invoices as paid', 'paid')
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('phone', 'like', "%$t%")))
            ->orderBy('name')->paginate(30)->withQueryString();

        return view('customers.index', ['customers' => $customers]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validated($request));

        return $request->expectsJson()
            ? response()->json(['id' => $customer->id, 'name' => $customer->name, 'label' => $customer->name.($customer->phone ? ' · '.$customer->phone : '')])
            : back()->with('success', __('Customer saved.'));
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validated($request));

        return back()->with('success', __('Customer saved.'));
    }

    /** Statement: invoices and payments. */
    public function show(Customer $customer)
    {
        return view('customers.show', [
            'customer' => $customer,
            'invoices' => $customer->invoices()->with('payments')->latest('date')->get(),
        ]);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'tin' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:190'],
            'credit_limit' => ['nullable', 'numeric', 'min:0'],
        ]);
        $data['credit_limit'] = (float) ($data['credit_limit'] ?? 0);

        return $data;
    }
}
