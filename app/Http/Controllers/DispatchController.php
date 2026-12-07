<?php

namespace App\Http\Controllers;

use App\Models\Dispatch;
use App\Models\Product;
use App\Models\Station;
use App\Models\StationStock;
use App\Services\Reference;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Kitchen hands finished goods to a sales station; the station confirms what arrived and sets prices. */
class DispatchController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Dispatch::with(['station', 'sender', 'receiver'])->withSum('items as qty_sent', 'qty_sent')->latest('date')->latest('id');
        if (! $user->can('dispatch') && ! $user->can('reports')) {
            $query->whereIn('station_id', $user->accessibleStations()->pluck('id'));
        }

        return view('dispatches.index', ['dispatches' => $query->paginate(25)]);
    }

    public function create()
    {
        return view('dispatches.create', [
            'stations' => Station::where('is_active', true)->orderBy('name')->get(),
            'products' => Product::where('is_active', true)->where('kitchen_stock', '>', 0)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, StockService $stock)
    {
        $data = $request->validate([
            'station_id' => ['required', 'integer'],
            'date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
        ]);
        $station = Station::where('is_active', true)->findOrFail($data['station_id']);

        $dispatch = DB::transaction(function () use ($data, $station, $request, $stock) {
            $dispatch = Dispatch::create([
                'reference' => Reference::next(Dispatch::class, 'DSP'),
                'station_id' => $station->id,
                'date' => $data['date'],
                'notes' => $data['notes'] ?? null,
                'dispatched_by' => $request->user()->id,
                'status' => 'pending',
            ]);
            foreach ($data['items'] as $i => $row) {
                $product = Product::find($row['product_id']) ?? throw ValidationException::withMessages(["items.$i.product_id" => __('Unknown product.')]);
                $unitCost = $stock->kitchenOut($product, $row['qty'], $dispatch, 'dispatch', $data['date']);
                $dispatch->items()->create(['product_id' => $product->id, 'qty_sent' => $row['qty'], 'unit_cost' => $unitCost]);
            }

            return $dispatch;
        });

        return redirect()->route('dispatches.show', $dispatch)->with('success', __('Products dispatched. The station must confirm receipt.'));
    }

    public function show(Request $request, Dispatch $dispatch)
    {
        $user = $request->user();
        abort_unless($user->can('dispatch') || $user->can('reports') || $user->canUseStation($dispatch->station_id), 403);
        $dispatch->load(['items.product', 'station', 'sender', 'receiver']);
        $prices = StationStock::where('station_id', $dispatch->station_id)->pluck('price', 'product_id');

        return view('dispatches.show', ['dispatch' => $dispatch, 'prices' => $prices]);
    }

    /** Station confirms quantities received (and optionally the selling price). */
    public function receive(Request $request, Dispatch $dispatch, StockService $stock)
    {
        abort_unless($request->user()->canUseStation($dispatch->station_id), 403);
        abort_if($dispatch->status !== 'pending', 422, __('This dispatch was already received.'));

        $data = $request->validate([
            'items' => ['required', 'array'],
            'items.*.qty_received' => ['required', 'numeric', 'min:0'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
        ]);
        $canPrice = $request->user()->can('set_price');

        DB::transaction(function () use ($dispatch, $data, $stock, $canPrice, $request) {
            $short = false;
            foreach ($dispatch->items()->with('product')->get() as $item) {
                $row = $data['items'][$item->id] ?? null;
                if (! $row) {
                    throw ValidationException::withMessages(['items' => __('Enter the quantity received for every product.')]);
                }
                $received = (float) $row['qty_received'];
                if ($received > $item->qty_sent + StockService::EPS) {
                    throw ValidationException::withMessages(['items' => __('You cannot receive more :item than was sent.', ['item' => $item->product->name])]);
                }
                $price = $canPrice && isset($row['price']) && $row['price'] !== '' ? (float) $row['price'] : null;
                $item->update(['qty_received' => $received, 'price' => $price]);
                if ($received > 0) {
                    $stock->stationIn($dispatch->station_id, $item->product, $received, $item->unit_cost, $dispatch, 'receive', $price, now()->toDateString());
                }
                $short = $short || abs($received - $item->qty_sent) > StockService::EPS;
            }
            $dispatch->update(['status' => $short ? 'discrepancy' : 'received', 'received_by' => $request->user()->id, 'received_at' => now()]);
        });

        return back()->with('success', __('Receipt confirmed. Stock is now available at the station.'));
    }
}
