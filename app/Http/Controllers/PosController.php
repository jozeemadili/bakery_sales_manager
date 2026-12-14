<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Station;
use App\Models\StationStock;
use App\Services\Reference;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Point of sale for walk-in customers, built for phones. */
class PosController extends Controller
{
    public function index(Request $request)
    {
        $stations = $request->user()->accessibleStations();
        if ($stations->count() === 1) {
            return redirect()->route('pos.show', $stations->first());
        }

        return view('pos.index', ['stations' => $stations]);
    }

    public function show(Request $request, Station $station)
    {
        abort_unless($request->user()->canUseStation($station), 403);

        $items = StationStock::where('station_id', $station->id)->where('qty', '>', 0)
            ->with('product.category')->get()
            ->filter(fn ($s) => $s->product && $s->product->is_active)
            ->sortBy('product.name')->values()
            ->map(fn ($s) => [
                'id' => $s->product_id,
                'name' => $s->product->name,
                'category' => $s->product->category?->name,
                'price' => $s->sellingPrice(),
                'stock' => $s->qty,
                'image' => $s->product->imageUrl(),
            ]);

        return view('pos.show', [
            'station' => $station,
            'items' => $items,
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'phone', 'credit_limit'])
                ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'owes' => $c->balance(), 'limit' => $c->credit_limit]),
            'maxDiscount' => $request->user()->can('unlimited_discount') ? 100 : $request->user()->tenant->attendant_max_discount,
        ]);
    }

    public function store(Request $request, Station $station, StockService $stock)
    {
        abort_unless($request->user()->canUseStation($station), 403);

        $data = $request->validate([
            'mode' => ['nullable', Rule::in(['sale', 'invoice'])],
            'customer_id' => ['nullable', 'integer', 'required_if:mode,invoice'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'order_discount' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['required_unless:mode,invoice', 'array'],
            'payments.*.method' => ['required', Rule::in(array_keys(SalePayment::METHODS))],
            'payments.*.amount' => ['required', 'numeric', 'min:0'],
            'payments.*.reference' => ['nullable', 'string', 'max:60'],
        ]);
        $user = $request->user();

        if (($data['mode'] ?? 'sale') === 'invoice') {
            return $this->proforma($data, $station, $user);
        }

        $sale = DB::transaction(function () use ($data, $station, $user, $stock) {
            $sale = Sale::create([
                'reference' => Reference::next(Sale::class, 'SAL'),
                'station_id' => $station->id,
                'user_id' => $user->id,
                'customer_id' => Customer::whereKey($data['customer_id'] ?? 0)->value('id'),
                'date' => now()->toDateString(),
                'subtotal' => 0, 'total' => 0, 'paid' => 0,
            ]);

            $subtotal = 0;
            $lineDiscount = 0;
            $cost = 0;
            foreach ($data['items'] as $i => $row) {
                $ss = StationStock::where(['station_id' => $station->id, 'product_id' => $row['product_id']])->with('product')->first();
                if (! $ss) {
                    throw ValidationException::withMessages(["items.$i" => __('This product is not available at the station.')]);
                }
                $price = $ss->sellingPrice(); // price always comes from the server
                $gross = round($price * $row['qty'], 2);
                $disc = min(round((float) ($row['discount'] ?? 0), 2), $gross);
                $unitCost = $stock->stationOut($station->id, $ss->product, $row['qty'], $sale, 'sale');
                $sale->items()->create(['product_id' => $ss->product_id, 'qty' => $row['qty'], 'price' => $price, 'discount' => $disc, 'total' => $gross - $disc, 'unit_cost' => $unitCost]);
                $subtotal += $gross;
                $lineDiscount += $disc;
                $cost += $unitCost * $row['qty'];
            }

            $orderDiscount = min(round((float) ($data['order_discount'] ?? 0), 2), $subtotal - $lineDiscount);
            $total = round($subtotal - $lineDiscount - $orderDiscount, 2);
            $this->checkDiscount($user, $subtotal, $lineDiscount + $orderDiscount);

            $paid = round(collect($data['payments'])->sum('amount'), 2);
            if ($paid + 0.005 < $total) {
                throw ValidationException::withMessages(['payments' => __('Payment is less than the total. Use an invoice for credit customers.')]);
            }
            $nonCash = collect($data['payments'])->where('method', '!=', 'cash')->sum('amount');
            if ($nonCash > $total + 0.005) {
                throw ValidationException::withMessages(['payments' => __('Only cash can be more than the total (to give change).')]);
            }
            foreach ($data['payments'] as $p) {
                if ($p['amount'] > 0) {
                    $sale->payments()->create($p);
                }
            }

            $sale->update(['subtotal' => $subtotal, 'line_discount' => $lineDiscount, 'order_discount' => $orderDiscount, 'total' => $total, 'paid' => $paid, 'change' => round($paid - $total, 2), 'cost' => round($cost, 2)]);

            return $sale;
        });

        return response()->json(['ok' => true, 'reference' => $sale->reference, 'total' => $sale->total, 'change' => $sale->change, 'receipt_url' => route('sales.show', $sale)]);
    }

    /**
     * Credit customer: the cart becomes a proforma invoice. No stock moves yet;
     * it is taken when the customer agrees and the proforma is confirmed.
     */
    private function proforma(array $data, Station $station, $user)
    {
        $customer = Customer::findOrFail($data['customer_id']);

        $invoice = DB::transaction(function () use ($data, $station, $user, $customer) {
            $invoice = Invoice::create([
                'reference' => Reference::next(Invoice::class, 'INV'),
                'station_id' => $station->id, 'customer_id' => $customer->id, 'user_id' => $user->id,
                'date' => now()->toDateString(), 'due_date' => $data['due_date'] ?? null, 'notes' => $data['notes'] ?? null,
                'status' => 'proforma', 'subtotal' => 0, 'total' => 0,
            ]);

            $subtotal = 0;
            $lineDiscount = 0;
            foreach ($data['items'] as $i => $row) {
                $ss = StationStock::where(['station_id' => $station->id, 'product_id' => $row['product_id']])->first()
                    ?? throw ValidationException::withMessages(["items.$i" => __('This product is not available at the station.')]);
                $price = $ss->sellingPrice();
                $gross = round($price * $row['qty'], 2);
                $disc = min(round((float) ($row['discount'] ?? 0), 2), $gross);
                $invoice->items()->create(['product_id' => $ss->product_id, 'qty' => $row['qty'], 'price' => $price, 'discount' => $disc, 'total' => $gross - $disc, 'unit_cost' => 0]);
                $subtotal += $gross;
                $lineDiscount += $disc;
            }
            $orderDiscount = min(round((float) ($data['order_discount'] ?? 0), 2), $subtotal - $lineDiscount);
            $this->checkDiscount($user, $subtotal, $lineDiscount + $orderDiscount);
            $invoice->update(['subtotal' => $subtotal, 'discount' => $lineDiscount + $orderDiscount, 'total' => round($subtotal - $lineDiscount - $orderDiscount, 2)]);

            return $invoice;
        });

        return response()->json(['ok' => true, 'mode' => 'invoice', 'reference' => $invoice->reference, 'total' => $invoice->total, 'customer' => $customer->name, 'invoice_url' => route('invoices.show', $invoice)]);
    }

    private function checkDiscount($user, float $subtotal, float $discount): void
    {
        if ($user->can('unlimited_discount') || $subtotal <= 0) {
            return;
        }
        $max = $user->tenant->attendant_max_discount;
        if ($discount / $subtotal * 100 > $max + 0.01) {
            throw ValidationException::withMessages(['discount' => __('Discount is above your limit of :max%. Ask a manager.', ['max' => $max])]);
        }
    }
}
