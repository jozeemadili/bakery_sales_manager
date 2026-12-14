<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Sale;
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

    /** Everything about one customer: what they bought (cash and invoice), the profit, what they owe and their payments. */
    public function show(Request $request, Customer $customer)
    {
        $all = Invoice::withDrafts()->where('customer_id', $customer->id)->with(['payments.user', 'station'])->latest('date')->latest('id')->get();
        $issued = $all->reject->isDraft();
        $sales = Sale::where('customer_id', $customer->id)->with(['station', 'payments'])->latest('date')->latest('id')->get();

        $bought = (float) $sales->sum('total') + (float) $issued->sum('total');
        $summary = [
            'bought' => $bought,
            'cash' => (float) $sales->sum('total'),
            'invoiced' => (float) $issued->sum('total'),
            'profit' => $bought - (float) $sales->sum('cost') - (float) $issued->sum('cost'),
            'owes' => (float) $issued->sum(fn ($i) => $i->balance()),
            'paidOnInvoices' => (float) $issued->sum('paid'),
            'proformas' => $all->where('status', 'proforma'),
            'overdue' => (float) $issued->filter(fn ($i) => $i->daysOverdue() > 0)->sum(fn ($i) => $i->balance()),
            'last' => collect([$sales->first()?->date, $issued->first()?->date])->filter()->max(),
        ];

        return view('customers.show', [
            'customer' => $customer,
            'invoices' => $all,
            'issued' => $issued,
            'open' => $issued->filter(fn ($i) => $i->balance() > 0.005)->sortBy('date')->values(),
            'sales' => $sales,
            'summary' => $summary,
            'showProfit' => $request->user()->can('reports'),
            'tab' => in_array($request->query('tab'), ['invoices', 'sales', 'statement'], true) ? $request->query('tab') : 'invoices',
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
