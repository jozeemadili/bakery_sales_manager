<?php

namespace App\Http\Controllers;

use App\Models\Dispatch;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\ProductionBatch;
use App\Models\Sale;
use App\Models\SalePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $tenant = $user->tenant;
        $stationIds = $user->accessibleStations()->pluck('id');
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $from = now()->subDays(29)->toDateString();      // 30-day window, today included
        $prevFrom = now()->subDays(59)->toDateString();
        $prevTo = now()->subDays(30)->toDateString();
        $scope = fn ($q) => $user->can('reports') ? $q : $q->whereIn('station_id', $stationIds);

        // Daily POS and invoice totals for the 30-day window, one entry per day.
        $daily = fn ($model) => $scope($model::where('date', '>=', $from))
            ->get(['date', 'total'])->groupBy(fn ($r) => $r->date->toDateString())->map->sum('total');
        $pos = $daily(Sale::class);
        $inv = $daily(Invoice::class);
        $days = collect(range(29, 0))->map(function ($i) use ($pos, $inv) {
            $d = now()->subDays($i)->toDateString();

            return ['date' => $d, 'pos' => round((float) ($pos[$d] ?? 0)), 'invoice' => round((float) ($inv[$d] ?? 0))];
        })->values();

        $sum = fn ($q, $col = 'total') => (float) $scope($q)->sum($col);
        $revenue30 = $sum(Sale::where('date', '>=', $from)) + $sum(Invoice::where('date', '>=', $from));
        $revenuePrev = $sum(Sale::whereBetween('date', [$prevFrom, $prevTo.' 23:59:59']))
            + $sum(Invoice::whereBetween('date', [$prevFrom, $prevTo.' 23:59:59']));
        $cost30 = $sum(Sale::where('date', '>=', $from), 'cost') + $sum(Invoice::where('date', '>=', $from), 'cost');

        $todaySales = $sum(Sale::whereDate('date', $today));
        $yesterdaySales = $sum(Sale::whereDate('date', $yesterday));

        // Top products by revenue (POS + invoices), last 30 days.
        $saleIds = $scope(Sale::where('date', '>=', $from))->pluck('id');
        $invoiceIds = $scope(Invoice::where('date', '>=', $from))->pluck('id');
        $topProducts = DB::query()->fromSub(
            DB::table('sale_items')->whereIn('sale_id', $saleIds->all() ?: [0])->select('product_id', 'qty', 'total')
                ->unionAll(DB::table('invoice_items')->whereIn('invoice_id', $invoiceIds->all() ?: [0])->select('product_id', 'qty', 'total')),
            'lines')
            ->join('products', 'products.id', '=', 'lines.product_id')
            ->groupBy('products.id', 'products.name')
            ->selectRaw('products.name as name, sum(lines.qty) as qty, sum(lines.total) as total')
            ->orderByDesc('total')->limit(6)->get();

        // How POS customers pay, last 30 days.
        $payments = DB::table('sale_payments')->whereIn('sale_id', $saleIds->all() ?: [0])
            ->groupBy('method')->selectRaw('method, sum(amount) as amount')->orderByDesc('amount')->get()
            ->map(fn ($p) => ['label' => __(SalePayment::METHODS[$p->method] ?? $p->method), 'amount' => (float) $p->amount]);

        // Revenue per sales station, last 30 days.
        $stationNames = $user->accessibleStations()->pluck('name', 'id');
        $byStation = $scope(Sale::where('date', '>=', $from))->groupBy('station_id')->selectRaw('station_id, sum(total) as t')->pluck('t', 'station_id');
        foreach ($scope(Invoice::where('date', '>=', $from))->groupBy('station_id')->selectRaw('station_id, sum(total) as t')->pluck('t', 'station_id') as $id => $t) {
            $byStation[$id] = ($byStation[$id] ?? 0) + $t;
        }
        $stations = $stationNames->map(fn ($name, $id) => ['name' => $name, 'total' => (float) ($byStation[$id] ?? 0)])
            ->sortByDesc('total')->values();

        return view('dashboard', [
            'tenant' => $tenant,
            'todaySales' => $todaySales,
            'salesDelta' => $yesterdaySales > 0 ? ($todaySales - $yesterdaySales) / $yesterdaySales * 100 : null,
            'todayCount' => $scope(Sale::whereDate('date', $today))->count(),
            'todayInvoiced' => $sum(Invoice::whereDate('date', $today)),
            'outstanding' => (float) $scope(Invoice::where('status', '!=', 'paid'))->sum(DB::raw('total - paid')),
            'overdueCount' => $scope(Invoice::where('status', '!=', 'paid')->whereNotNull('due_date')->whereDate('due_date', '<', $today))->count(),
            'todayProduced' => (float) ProductionBatch::whereDate('date', $today)->withSum('outputs', 'qty')->get()->sum('outputs_sum_qty'),
            'revenue30' => $revenue30,
            'revenueDelta' => $revenuePrev > 0 ? ($revenue30 - $revenuePrev) / $revenuePrev * 100 : null,
            'profit30' => $revenue30 - $cost30,
            'expenses30' => $user->can('reports') ? (float) Expense::where('date', '>=', $from)->sum('amount') : 0.0,
            'margin30' => $revenue30 > 0 ? ($revenue30 - $cost30) / $revenue30 * 100 : null,
            'days' => $days,
            'topProducts' => $topProducts,
            'payments' => $payments,
            'stations' => $stations,
            'pendingDispatches' => Dispatch::with('station')->where('status', 'pending')->whereIn('station_id', $stationIds->all() ?: [0])->get(),
            'lowMaterials' => $user->can('materials') ? Material::where('is_active', true)->get()->filter->isLow() : collect(),
        ]);
    }
}
