<?php

namespace App\Http\Controllers;

use App\Models\Dispatch;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\ProductionBatch;
use App\Models\Sale;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $tenant = $user->tenant;
        $stationIds = $user->accessibleStations()->pluck('id');
        $today = now()->toDateString();
        $scope = fn ($q) => $user->can('reports') ? $q : $q->whereIn('station_id', $stationIds);

        return view('dashboard', [
            'tenant' => $tenant,
            'todaySales' => (float) $scope(Sale::whereDate('date', $today))->sum('total'),
            'todayCount' => $scope(Sale::whereDate('date', $today))->count(),
            'todayInvoiced' => (float) $scope(Invoice::whereDate('date', $today))->sum('total'),
            'outstanding' => (float) $scope(Invoice::where('status', '!=', 'paid'))->sum(\DB::raw('total - paid')),
            'todayProduced' => (float) ProductionBatch::whereDate('date', $today)->withSum('outputs', 'qty')->get()->sum('outputs_sum_qty'),
            'pendingDispatches' => Dispatch::with('station')->where('status', 'pending')->whereIn('station_id', $stationIds->all() ?: [0])->get(),
            'lowMaterials' => $user->can('materials') ? Material::where('is_active', true)->get()->filter->isLow() : collect(),
            'week' => $scope(Sale::where('date', '>=', now()->subDays(6)->toDateString()))->get(['date', 'total'])->groupBy(fn ($s) => $s->date->toDateString())->map->sum('total'),
        ]);
    }
}
