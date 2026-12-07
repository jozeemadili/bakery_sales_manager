<?php

namespace App\Services;

use App\Models\Material;
use App\Models\Product;
use App\Models\StationStock;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * The only place that changes stock. Every change writes a StockMovement (ledger) and
 * updates the cached quantity: materials.stock_qty, products.kitchen_stock, station_stocks.qty.
 * Call inside a DB transaction.
 */
class StockService
{
    public const EPS = 0.0005;

    /** Materials in (purchase). Updates weighted average cost. */
    public function materialIn(Material $material, float $qty, float $unitCost, Model $source, string $type = 'receipt', ?string $date = null): void
    {
        $m = Material::lockForUpdate()->findOrFail($material->id);
        $current = max(0, $m->stock_qty);
        $m->avg_cost = ($current + $qty) > 0 ? (($current * $m->avg_cost) + ($qty * $unitCost)) / ($current + $qty) : $unitCost;
        $m->stock_qty += $qty;
        $m->save();

        $this->log('material', null, 'material', $m->id, $type, $qty, $unitCost, $source, $date);
    }

    /** Materials out (production / adjustment). Returns the unit cost used. */
    public function materialOut(Material $material, float $qty, Model $source, string $type = 'production', ?string $date = null, bool $allowNegative = false): float
    {
        $m = Material::lockForUpdate()->findOrFail($material->id);
        if (! $allowNegative && $m->stock_qty + self::EPS < $qty) {
            throw ValidationException::withMessages(['stock' => __('Not enough :item in stock (available: :qty).', ['item' => $m->name, 'qty' => $this->fmt($m->stock_qty).' '.$m->base_unit])]);
        }
        $m->stock_qty -= $qty;
        $m->save();

        $this->log('material', null, 'material', $m->id, $type, -$qty, $m->avg_cost, $source, $date);

        return (float) $m->avg_cost;
    }

    /** Finished goods into the kitchen store (production, returns from stations). */
    public function kitchenIn(Product $product, float $qty, float $unitCost, Model $source, string $type = 'production', ?string $date = null): void
    {
        $p = Product::lockForUpdate()->findOrFail($product->id);
        $current = max(0, $p->kitchen_stock);
        $p->avg_cost = ($current + $qty) > 0 ? (($current * $p->avg_cost) + ($qty * $unitCost)) / ($current + $qty) : $unitCost;
        $p->kitchen_stock += $qty;
        $p->save();

        $this->log('kitchen', null, 'product', $p->id, $type, $qty, $unitCost, $source, $date);
    }

    /** Finished goods out of the kitchen store (dispatch, waste). Returns unit cost. */
    public function kitchenOut(Product $product, float $qty, Model $source, string $type = 'dispatch', ?string $date = null): float
    {
        $p = Product::lockForUpdate()->findOrFail($product->id);
        if ($p->kitchen_stock + self::EPS < $qty) {
            throw ValidationException::withMessages(['stock' => __('Not enough :item in the kitchen store (available: :qty).', ['item' => $p->name, 'qty' => $this->fmt($p->kitchen_stock)])]);
        }
        $p->kitchen_stock -= $qty;
        $p->save();

        $this->log('kitchen', null, 'product', $p->id, $type, -$qty, $p->avg_cost, $source, $date);

        return (float) $p->avg_cost;
    }

    public function stationIn(int $stationId, Product $product, float $qty, float $unitCost, Model $source, string $type = 'receive', ?float $price = null, ?string $date = null): StationStock
    {
        $s = StationStock::lockForUpdate()->firstOrCreate(['station_id' => $stationId, 'product_id' => $product->id]);
        $current = max(0, $s->qty);
        $s->unit_cost = ($current + $qty) > 0 ? (($current * $s->unit_cost) + ($qty * $unitCost)) / ($current + $qty) : $unitCost;
        $s->qty += $qty;
        if ($price !== null) {
            $s->price = $price;
        }
        $s->save();

        $this->log('station', $stationId, 'product', $product->id, $type, $qty, $unitCost, $source, $date);

        return $s;
    }

    /** Out of a station (sale, invoice, return, waste). Returns the station's unit cost. */
    public function stationOut(int $stationId, Product $product, float $qty, Model $source, string $type = 'sale', ?string $date = null): float
    {
        $s = StationStock::lockForUpdate()->where(['station_id' => $stationId, 'product_id' => $product->id])->first();
        if (! $s || $s->qty + self::EPS < $qty) {
            throw ValidationException::withMessages(['stock' => __('Not enough :item at this station (available: :qty).', ['item' => $product->name, 'qty' => $this->fmt($s->qty ?? 0)])]);
        }
        $s->qty -= $qty;
        $s->save();

        $this->log('station', $stationId, 'product', $product->id, $type, -$qty, $s->unit_cost, $source, $date);

        return (float) $s->unit_cost;
    }

    /** Count correction at a station (positive or negative). */
    public function stationAdjust(int $stationId, Product $product, float $delta, Model $source, ?string $date = null): void
    {
        if (abs($delta) < self::EPS) {
            return;
        }
        $s = StationStock::lockForUpdate()->firstOrCreate(['station_id' => $stationId, 'product_id' => $product->id]);
        $s->qty += $delta;
        $s->save();

        $this->log('station', $stationId, 'product', $product->id, 'adjust', $delta, $s->unit_cost, $source, $date);
    }

    private function log(string $location, ?int $stationId, string $itemType, int $itemId, string $type, float $qty, float $unitCost, Model $source, ?string $date): void
    {
        StockMovement::create([
            'location' => $location,
            'station_id' => $stationId,
            'item_type' => $itemType,
            'item_id' => $itemId,
            'type' => $type,
            'qty' => $qty,
            'unit_cost' => $unitCost,
            'source_type' => $source->getMorphClass(),
            'source_id' => $source->getKey(),
            'user_id' => auth()->id(),
            'date' => $date ?? now()->toDateString(),
        ]);
    }

    private function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
    }
}
