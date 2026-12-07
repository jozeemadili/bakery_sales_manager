<?php

namespace App\Http\Controllers;

use App\Models\Station;
use App\Models\StationStock;
use App\Models\User;
use Illuminate\Http\Request;

class StationController extends Controller
{
    public function index(Request $request)
    {
        return view('stations.index', [
            'stations' => Station::with('users')->withSum('stocks as stock_qty', 'qty')->orderBy('name')->get(),
            'staff' => User::where('tenant_id', $request->user()->tenant_id)->whereIn('role', ['attendant', 'manager'])->orderBy('name')->get(),
            'canAdd' => $request->user()->tenant->withinLimit('stations'),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->tenant->withinLimit('stations'), 403, __('Your plan does not allow more stations. Please upgrade.'));

        $station = Station::create($this->validated($request) + ['is_active' => true]);
        $station->users()->sync($this->userIds($request));

        return back()->with('success', __('Station created.'));
    }

    public function show(Station $station)
    {
        return redirect()->route('stations.stock', $station);
    }

    public function edit(Station $station)
    {
        return redirect()->route('stations.index');
    }

    public function update(Request $request, Station $station)
    {
        $data = $this->validated($request);
        $data['is_active'] = $request->boolean('is_active');
        $station->update($data);
        $station->users()->sync($this->userIds($request));

        return back()->with('success', __('Station updated.'));
    }

    /** Stock and prices at one station. Price changes need the set_price ability. */
    public function stock(Request $request, Station $station)
    {
        abort_unless($request->user()->canUseStation($station), 403);

        return view('stations.stock', [
            'station' => $station,
            'stocks' => StationStock::where('station_id', $station->id)->with('product')->get()->sortBy('product.name'),
        ]);
    }

    /** Selling prices at this station (blank = product default price). */
    public function prices(Request $request, Station $station)
    {
        abort_unless($request->user()->canUseStation($station), 403);
        $request->validate(['prices' => ['array'], 'prices.*' => ['nullable', 'numeric', 'min:0']]);

        foreach ((array) $request->input('prices', []) as $stockId => $price) {
            StationStock::where('station_id', $station->id)->whereKey($stockId)
                ->update(['price' => $price === null || $price === '' ? null : $price]);
        }

        return back()->with('success', __('Prices saved.'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
    }

    private function userIds(Request $request): array
    {
        return User::where('tenant_id', $request->user()->tenant_id)->whereIn('id', (array) $request->input('users', []))->pluck('id')->all();
    }
}
