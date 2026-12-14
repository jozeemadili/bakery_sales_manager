<?php

namespace App\Http\Controllers;

use App\Models\DayClosing;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Models\Station;
use App\Models\StationStock;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * End of day per station: count what is left, return or write off leftovers, and check the cash.
 * Expected stock = what the system holds now (opening + received - sold - invoiced).
 */
class DayClosingController extends Controller
{
    public function index(Request $request)
    {
        $ids = $request->user()->accessibleStations()->pluck('id');

        return view('closings.index', [
            'closings' => DayClosing::with(['station', 'user'])->whereIn('station_id', $ids)->latest('date')->paginate(30),
            'stations' => $request->user()->accessibleStations(),
        ]);
    }

    public function create(Request $request)
    {
        $station = Station::findOrFail($request->integer('station_id') ?: $request->user()->accessibleStations()->first()?->id);
        abort_unless($request->user()->canUseStation($station), 403);
        $date = now()->toDateString();

        if ($existing = DayClosing::where('station_id', $station->id)->whereDate('date', $date)->first()) {
            return redirect()->route('closings.show', $existing)->with('error', __('This station is already closed for today.'));
        }

        return view('closings.create', [
            'station' => $station,
            'date' => $date,
            'stocks' => StationStock::where('station_id', $station->id)->with('product')->get()->filter(fn ($s) => $s->qty > 0 || $this->movedToday($station->id, $s->product_id, $date))->sortBy('product.name'),
            'today' => $this->todayMovements($station->id, $date),
            'payments' => $this->paymentsSummary($station->id, $date),
            'invoices' => $this->invoiceSummary($station->id, $date),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $request->validate([
            'station_id' => ['required', 'integer'],
            'counted_cash' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['array'],
            'items.*.counted' => ['required', 'numeric', 'min:0'],
            'items.*.returned' => ['nullable', 'numeric', 'min:0'],
            'items.*.wasted' => ['nullable', 'numeric', 'min:0'],
        ]);
        $station = Station::findOrFail($data['station_id']);
        abort_unless($request->user()->canUseStation($station), 403);
        $date = now()->toDateString();

        $closing = DB::transaction(function () use ($data, $station, $date, $stock, $request) {
            if (DayClosing::where('station_id', $station->id)->whereDate('date', $date)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages(['station_id' => __('This station is already closed for today.')]);
            }
            $payments = $this->paymentsSummary($station->id, $date);
            $closing = DayClosing::create([
                'station_id' => $station->id, 'date' => $date, 'user_id' => $request->user()->id,
                'expected_cash' => $payments['expected_cash'], 'counted_cash' => $data['counted_cash'],
                'payments_summary' => $payments['by_method'], 'notes' => $data['notes'] ?? null,
                'invoice_summary' => $this->invoiceSummary($station->id, $date),
            ]);

            foreach ((array) ($data['items'] ?? []) as $productId => $row) {
                $ss = StationStock::where(['station_id' => $station->id, 'product_id' => $productId])->with('product')->first();
                if (! $ss) {
                    continue;
                }
                $expected = (float) $ss->qty;
                $counted = (float) $row['counted'];
                $returned = (float) ($row['returned'] ?? 0);
                $wasted = (float) ($row['wasted'] ?? 0);
                if ($returned + $wasted > $counted + StockService::EPS) {
                    throw ValidationException::withMessages(['items' => __('Returned plus wasted :item cannot be more than counted.', ['item' => $ss->product->name])]);
                }
                $variance = $counted - $expected;
                $stock->stationAdjust($station->id, $ss->product, $variance, $closing, $date);
                if ($returned > 0) {
                    $cost = $stock->stationOut($station->id, $ss->product, $returned, $closing, 'return', $date);
                    $stock->kitchenIn($ss->product, $returned, $cost, $closing, 'return', $date);
                }
                if ($wasted > 0) {
                    $stock->stationOut($station->id, $ss->product, $wasted, $closing, 'waste', $date);
                }
                $closing->items()->create(['product_id' => $productId, 'expected' => $expected, 'counted' => $counted, 'returned' => $returned, 'wasted' => $wasted, 'variance' => $variance]);
            }

            return $closing;
        });

        return redirect()->route('closings.show', $closing)->with('success', __('Day closed.'));
    }

    public function show(Request $request, DayClosing $closing)
    {
        abort_unless($request->user()->canUseStation($closing->station_id), 403);

        return view('closings.show', ['closing' => $closing->load(['items.product', 'station', 'user'])]);
    }

    private function movedToday(int $stationId, int $productId, string $date): bool
    {
        return StockMovement::where(['location' => 'station', 'station_id' => $stationId, 'item_id' => $productId])->whereDate('date', $date)->exists();
    }

    /** Received / sold / invoiced today per product at this station. */
    private function todayMovements(int $stationId, string $date): array
    {
        return StockMovement::where(['location' => 'station', 'station_id' => $stationId])->whereDate('date', $date)
            ->selectRaw('item_id, type, SUM(qty) as qty')->groupBy('item_id', 'type')->get()
            ->groupBy('item_id')->map(fn ($g) => $g->pluck('qty', 'type')->map(fn ($q) => abs((float) $q)))->all();
    }

    /**
     * Credit at this station: invoices issued today and how much of them is unpaid,
     * proformas waiting, payments collected on invoices today, and all money still outside.
     */
    public function invoiceSummary(int $stationId, string $date): array
    {
        $today = Invoice::where('station_id', $stationId)->whereDate('date', $date)->get(['total', 'paid']);
        $open = Invoice::where('station_id', $stationId)->where('status', '!=', 'paid')->get(['customer_id', 'total', 'paid']);
        $proformas = Invoice::withDrafts()->where('station_id', $stationId)->where('status', 'proforma')->get(['total']);
        $collected = (float) InvoicePayment::query()->join('invoices', 'invoices.id', '=', 'invoice_payments.invoice_id')
            ->where('invoices.station_id', $stationId)->whereDate('invoice_payments.date', $date)->sum('invoice_payments.amount');

        return [
            'issued_count' => $today->count(),
            'issued_total' => round((float) $today->sum('total'), 2),
            'issued_unpaid' => round((float) $today->sum(fn ($i) => $i->total - $i->paid), 2),
            'collected' => round($collected, 2),
            'proforma_count' => $proformas->count(),
            'proforma_total' => round((float) $proformas->sum('total'), 2),
            'outstanding' => round((float) $open->sum(fn ($i) => $i->total - $i->paid), 2),
            'open_count' => $open->count(),
            'customers_owing' => $open->pluck('customer_id')->unique()->count(),
        ];
    }

    public function paymentsSummary(int $stationId, string $date): array
    {
        $byMethod = SalePayment::query()->join('sales', 'sales.id', '=', 'sale_payments.sale_id')
            ->where('sales.station_id', $stationId)->whereDate('sales.date', $date)
            ->selectRaw('sale_payments.method, SUM(sale_payments.amount) as amount')->groupBy('sale_payments.method')
            ->pluck('amount', 'method')->map(fn ($a) => (float) $a)->all();
        $change = (float) Sale::where('station_id', $stationId)->whereDate('date', $date)->sum('change');
        if (isset($byMethod['cash'])) {
            $byMethod['cash'] -= $change;
        }
        $invoicePay = InvoicePayment::query()->join('invoices', 'invoices.id', '=', 'invoice_payments.invoice_id')
            ->where('invoices.station_id', $stationId)->whereDate('invoice_payments.date', $date)
            ->selectRaw('invoice_payments.method, SUM(invoice_payments.amount) as amount')->groupBy('invoice_payments.method')
            ->pluck('amount', 'method');
        foreach ($invoicePay as $method => $amount) {
            $byMethod[$method] = ($byMethod[$method] ?? 0) + (float) $amount;
        }

        return ['by_method' => $byMethod, 'expected_cash' => round($byMethod['cash'] ?? 0, 2)];
    }
}
