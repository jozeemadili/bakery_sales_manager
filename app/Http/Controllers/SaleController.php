<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Sale::with(['station', 'user', 'payments'])->latest('id');
        if (! $user->can('reports')) {
            $query->whereIn('station_id', $user->accessibleStations()->pluck('id'));
        }
        if ($request->filled('date')) {
            $query->whereDate('date', $request->date('date'));
        }

        return view('sales.index', ['sales' => $query->paginate(30)->withQueryString()]);
    }

    /** Receipt (58/80 mm printable). */
    public function show(Request $request, Sale $sale)
    {
        abort_unless($request->user()->can('reports') || $request->user()->canUseStation($sale->station_id), 403);

        return view('sales.receipt', ['sale' => $sale->load(['items.product', 'payments', 'station', 'user', 'customer']), 'tenant' => $request->user()->tenant]);
    }
}
