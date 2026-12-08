<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Station;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $stations = $user->can('reports') ? Station::orderBy('name')->get() : $user->accessibleStations();
        $from = $request->query('from', $request->query('date', now()->toDateString()));
        $to = $request->query('to', $request->query('date', now()->toDateString()));

        $query = Sale::query()
            ->whereIn('station_id', $stations->pluck('id'))
            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->when($request->integer('station_id'), fn ($q, $id) => $q->where('station_id', $id))
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('reference', 'like', "%$term%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%$term%"))));

        $totals = [
            'count' => (clone $query)->count(),
            'total' => (float) (clone $query)->sum('total'),
            'discount' => (float) (clone $query)->sum(\DB::raw('line_discount + order_discount')),
        ];

        return view('sales.index', [
            'sales' => $query->with(['station', 'user', 'payments', 'customer'])->latest('id')->paginate(30)->withQueryString(),
            'stations' => $stations, 'from' => $from, 'to' => $to, 'totals' => $totals,
        ]);
    }

    /** Receipt (58/80 mm printable). */
    public function show(Request $request, Sale $sale)
    {
        abort_unless($request->user()->can('reports') || $request->user()->canUseStation($sale->station_id), 403);

        return view('sales.receipt', ['sale' => $sale->load(['items.product', 'payments', 'station', 'user', 'customer']), 'tenant' => $request->user()->tenant]);
    }
}
