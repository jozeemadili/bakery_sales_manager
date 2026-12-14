<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\SalePayment;
use App\Models\Station;
use App\Models\StationStock;
use App\Services\Reference;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Credit sales: goods leave the station now, the customer pays later. */
class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $stations = $user->can('reports') ? Station::orderBy('name')->get() : $user->accessibleStations();

        $base = Invoice::withDrafts()
            ->whereIn('station_id', $stations->pluck('id'))
            ->when($request->integer('station_id'), fn ($q, $id) => $q->where('station_id', $id))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('reference', 'like', "%$term%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$term%"))));
        $open = (clone $base)->whereNotIn('status', ['paid', ...Invoice::DRAFT])->get(['id', 'total', 'paid', 'due_date', 'status']);

        $totals = [
            'outstanding' => (float) $open->sum(fn ($i) => $i->total - $i->paid),
            'open' => $open->count(),
            'overdue' => (float) $open->filter(fn ($i) => $i->daysOverdue() > 0)->sum(fn ($i) => $i->total - $i->paid),
            'counts' => (clone $base)->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status'),
        ];

        $query = (clone $base)->when($request->query('status'), fn ($q, $status) => $q->where('status', $status),
            fn ($q) => $q->where('status', '!=', 'cancelled'));
        $totals['proforma'] = (float) (clone $base)->where('status', 'proforma')->sum('total');

        return view('invoices.index', [
            'invoices' => $query->with(['customer', 'station'])->latest('date')->latest('id')->paginate(30)->withQueryString(),
            'stations' => $stations, 'totals' => $totals,
        ]);
    }

    public function create(Request $request)
    {
        $stations = $request->user()->accessibleStations();
        $stocks = StationStock::whereIn('station_id', $stations->pluck('id'))->where('qty', '>', 0)->with('product')->get()
            ->groupBy('station_id')->map(fn ($g) => $g->map(fn ($s) => ['id' => $s->product_id, 'name' => $s->product->name, 'price' => $s->sellingPrice(), 'stock' => $s->qty])->values());

        return view('invoices.create', [
            'stations' => $stations,
            'stocks' => $stocks,
            'customers' => Customer::orderBy('name')->get(),
            'canPrice' => $request->user()->can('set_price'),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $user = $request->user();
        $data = $request->validate([
            'station_id' => ['required', 'integer'],
            'customer_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', Rule::in(array_keys(SalePayment::METHODS))],
        ]);
        abort_unless($user->canUseStation((int) $data['station_id']), 403);
        $customer = Customer::findOrFail($data['customer_id']);

        $invoice = DB::transaction(function () use ($data, $user, $customer, $stock) {
            $invoice = Invoice::create([
                'reference' => Reference::next(Invoice::class, 'INV'),
                'station_id' => $data['station_id'],
                'customer_id' => $customer->id,
                'user_id' => $user->id,
                'date' => $data['date'],
                'due_date' => $data['due_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'subtotal' => 0, 'total' => 0,
            ]);

            $subtotal = 0;
            $lineDiscount = 0;
            $cost = 0;
            foreach ($data['items'] as $i => $row) {
                $ss = StationStock::where(['station_id' => $data['station_id'], 'product_id' => $row['product_id']])->with('product')->first()
                    ?? throw ValidationException::withMessages(["items.$i" => __('This product is not available at the station.')]);
                $price = $user->can('set_price') && isset($row['price']) && $row['price'] !== '' ? (float) $row['price'] : $ss->sellingPrice();
                $gross = round($price * $row['qty'], 2);
                $disc = min(round((float) ($row['discount'] ?? 0), 2), $gross);
                $unitCost = $stock->stationOut($data['station_id'], $ss->product, $row['qty'], $invoice, 'invoice', $data['date']);
                $invoice->items()->create(['product_id' => $ss->product_id, 'qty' => $row['qty'], 'price' => $price, 'discount' => $disc, 'total' => $gross - $disc, 'unit_cost' => $unitCost]);
                $subtotal += $gross;
                $lineDiscount += $disc;
                $cost += $unitCost * $row['qty'];
            }
            $orderDiscount = min(round((float) ($data['discount'] ?? 0), 2), $subtotal - $lineDiscount);
            $total = round($subtotal - $lineDiscount - $orderDiscount, 2);

            if (! $user->can('unlimited_discount') && $subtotal > 0
                && ($lineDiscount + $orderDiscount) / $subtotal * 100 > $user->tenant->attendant_max_discount + 0.01) {
                throw ValidationException::withMessages(['discount' => __('Discount is above your limit of :max%. Ask a manager.', ['max' => $user->tenant->attendant_max_discount])]);
            }
            if ($customer->credit_limit > 0 && ! $user->can('unlimited_discount')
                && $customer->balance() + $total - (float) ($data['payment_amount'] ?? 0) > $customer->credit_limit + 0.005) {
                throw ValidationException::withMessages(['customer_id' => __('This invoice takes :name over the credit limit.', ['name' => $customer->name])]);
            }

            $invoice->update(['subtotal' => $subtotal, 'discount' => $lineDiscount + $orderDiscount, 'total' => $total, 'cost' => round($cost, 2)]);

            if (($amount = (float) ($data['payment_amount'] ?? 0)) > 0) {
                $this->recordPayment($invoice, min($amount, $total), $data['payment_method'] ?? 'cash', null, $data['date'], $user->id);
            }
            $invoice->refreshStatus();

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)->with('success', __('Invoice created.'));
    }

    public function show(Request $request, Invoice $invoice)
    {
        abort_unless($request->user()->can('reports') || $request->user()->canUseStation($invoice->station_id), 403);

        return view('invoices.show', ['invoice' => $invoice->load(['items.product', 'payments.user', 'customer', 'station', 'user', 'confirmer']), 'tenant' => $request->user()->tenant]);
    }

    /**
     * The customer agreed to the proforma: it becomes an invoice dated today,
     * the goods leave the station now and the amount is added to the customer's debt.
     */
    public function confirm(Request $request, Invoice $invoice, StockService $stock)
    {
        $user = $request->user();
        abort_unless($user->can('reports') || $user->canUseStation($invoice->station_id), 403);
        abort_unless($invoice->isProforma(), 422, __('Only a proforma can be confirmed.'));
        $customer = $invoice->customer;

        DB::transaction(function () use ($invoice, $user, $customer, $stock) {
            $today = now()->toDateString();
            $cost = 0;
            foreach ($invoice->items()->with('product')->get() as $item) {
                $unitCost = $stock->stationOut($invoice->station_id, $item->product, (float) $item->qty, $invoice, 'invoice', $today);
                $item->update(['unit_cost' => $unitCost]);
                $cost += $unitCost * $item->qty;
            }
            if ($customer->credit_limit > 0 && ! $user->can('unlimited_discount')
                && $customer->balance() + $invoice->total > $customer->credit_limit + 0.005) {
                throw ValidationException::withMessages(['customer_id' => __('This invoice takes :name over the credit limit.', ['name' => $customer->name])]);
            }
            $invoice->forceFill(['status' => 'unpaid', 'date' => $today, 'cost' => round($cost, 2), 'confirmed_at' => now(), 'confirmed_by' => $user->id])->save();
            $invoice->refreshStatus();
        });

        return back()->with('success', __('Confirmed. :ref is now an invoice and the goods left the station.', ['ref' => $invoice->reference]));
    }

    /** The customer did not take the proforma. Nothing was taken from stock, so nothing to undo. */
    public function cancel(Request $request, Invoice $invoice)
    {
        abort_unless($request->user()->can('reports') || $request->user()->canUseStation($invoice->station_id), 403);
        abort_unless($invoice->isProforma(), 422, __('Only a proforma can be cancelled.'));
        $invoice->update(['status' => 'cancelled']);

        return back()->with('success', __('Proforma cancelled.'));
    }

    public function pay(Request $request, Invoice $invoice)
    {
        abort_unless($request->user()->can('reports') || $request->user()->canUseStation($invoice->station_id), 403);
        if ($invoice->isDraft()) {
            throw ValidationException::withMessages(['amount' => __('Confirm the proforma before taking payment.')]);
        }
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', Rule::in(array_keys(SalePayment::METHODS))],
            'reference' => ['nullable', 'string', 'max:60'],
            'date' => ['required', 'date'],
        ]);
        if ($data['amount'] > $invoice->balance() + 0.005) {
            throw ValidationException::withMessages(['amount' => __('Amount is more than the balance (:balance).', ['balance' => number_format($invoice->balance())])]);
        }

        DB::transaction(function () use ($invoice, $data, $request) {
            $this->recordPayment($invoice, $data['amount'], $data['method'], $data['reference'] ?? null, $data['date'], $request->user()->id);
            $invoice->refreshStatus();
        });

        return back()->with('success', __('Payment recorded.'));
    }

    private function recordPayment(Invoice $invoice, float $amount, string $method, ?string $reference, string $date, int $userId): void
    {
        $invoice->payments()->create(['amount' => $amount, 'method' => $method, 'reference' => $reference, 'date' => $date, 'user_id' => $userId]);
        $invoice->paid = round($invoice->paid + $amount, 2);
        $invoice->save();
    }
}
