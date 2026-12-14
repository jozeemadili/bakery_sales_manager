<?php

namespace App\Console\Commands;

use App\Models\Material;
use App\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Start a bakery's materials from a clean list: removes its test materials, material receipts and
 * production batches (with their stock movements), then loads the materials and purchase units from JSON.
 * Refuses when the bakery already has sales, invoices or dispatches, unless --with-sales says those are test data too;
 * then they go as well (station prices, products, customers, users and branding stay).
 */
#[Signature('app:reset-materials {tenant : Bakery slug} {file : JSON list of materials} {--with-sales : Also wipe test sales, invoices, dispatches, day closings and station stock}
    {--force : Do not ask for confirmation}')]
#[Description("Wipe a bakery's test materials, receipts and batches, then load a clean materials list")]
class ResetMaterials extends Command
{
    public function handle(): int
    {
        $tenant = Tenant::where('slug', $this->argument('tenant'))->first();
        if (! $tenant) {
            $this->error('No bakery with slug '.$this->argument('tenant'));

            return self::FAILURE;
        }

        $list = json_decode((string) @file_get_contents($this->argument('file')), true);
        if (! is_array($list) || $list === []) {
            $this->error('Could not read a materials list from '.$this->argument('file'));

            return self::FAILURE;
        }
        foreach ($list as $i => $m) {
            if (empty($m['name']) || ! array_key_exists($m['base_unit'] ?? '', Material::BASE_UNITS)) {
                $this->error("Row $i: needs a name and a base unit (kg, g, L, ml, pcs).");

                return self::FAILURE;
            }
        }

        $id = $tenant->id;
        $withSales = (bool) $this->option('with-sales');
        $trading = collect(['sales', 'invoices', 'dispatches', 'day_closings'])->mapWithKeys(fn ($t) => [$t => DB::table($t)->where('tenant_id', $id)->count()]);
        if (! $withSales && ($table = $trading->filter()->keys()->first())) {
            $this->error("{$tenant->name} already has $table. Refusing to wipe a bakery that is trading (use --with-sales if it is test data).");

            return self::FAILURE;
        }

        $materialIds = DB::table('materials')->where('tenant_id', $id)->pluck('id');
        $batchIds = DB::table('production_batches')->where('tenant_id', $id)->pluck('id');
        $receiptIds = DB::table('material_receipts')->where('tenant_id', $id)->pluck('id');
        $this->info("{$tenant->name}: will delete {$materialIds->count()} materials, {$receiptIds->count()} receipts, {$batchIds->count()} batches"
            .($withSales ? ', '.$trading->map(fn ($n, $t) => "$n $t")->join(', ').' and all station stock' : '')
            .', then load '.count($list).' materials.');

        if (! $this->option('force') && ! $this->confirm('Continue? This cannot be undone.')) {
            return self::FAILURE;
        }

        DB::transaction(function () use ($id, $materialIds, $batchIds, $receiptIds, $list, $withSales) {
            if ($withSales) {
                $ids = fn ($t) => DB::table($t)->where('tenant_id', $id)->pluck('id');
                $sales = $ids('sales');
                $invoices = $ids('invoices');
                $dispatches = $ids('dispatches');
                $closings = $ids('day_closings');
                DB::table('sale_payments')->whereIn('sale_id', $sales)->delete();
                DB::table('sale_items')->whereIn('sale_id', $sales)->delete();
                DB::table('sales')->whereIn('id', $sales)->delete();
                DB::table('invoice_payments')->whereIn('invoice_id', $invoices)->delete();
                DB::table('invoice_items')->whereIn('invoice_id', $invoices)->delete();
                DB::table('invoices')->whereIn('id', $invoices)->delete();
                DB::table('dispatch_items')->whereIn('dispatch_id', $dispatches)->delete();
                DB::table('dispatches')->whereIn('id', $dispatches)->delete();
                DB::table('day_closing_items')->whereIn('day_closing_id', $closings)->delete();
                DB::table('day_closings')->whereIn('id', $closings)->delete();
                // Keep each station's own prices, only empty the shelves.
                DB::table('station_stocks')->whereIn('station_id', DB::table('stations')->where('tenant_id', $id)->pluck('id'))->update(['qty' => 0]);
                DB::table('stock_movements')->where('tenant_id', $id)->delete();
            }
            DB::table('stock_movements')->where('tenant_id', $id)
                ->where(fn ($q) => $q->where('item_type', 'material')->orWhereIn('type', ['production', 'waste']))->delete();
            DB::table('batch_inputs')->whereIn('production_batch_id', $batchIds)->delete();
            DB::table('batch_outputs')->whereIn('production_batch_id', $batchIds)->delete();
            DB::table('production_batches')->whereIn('id', $batchIds)->delete();
            DB::table('material_receipt_items')->whereIn('material_receipt_id', $receiptIds)->delete();
            DB::table('material_receipts')->whereIn('id', $receiptIds)->delete();
            DB::table('recipe_items')->whereIn('material_id', $materialIds)->delete();
            DB::table('material_units')->whereIn('material_id', $materialIds)->delete();
            DB::table('materials')->whereIn('id', $materialIds)->delete();
            // Kitchen stock came only from the deleted batches.
            DB::table('products')->where('tenant_id', $id)->update(['kitchen_stock' => 0, 'avg_cost' => 0]);

            foreach ($list as $m) {
                $material = new Material(['name' => trim($m['name']), 'base_unit' => $m['base_unit'], 'reorder_level' => (float) ($m['reorder_level'] ?? 0), 'is_active' => true]);
                $material->tenant_id = $id;
                $material->save();
                foreach ($m['units'] ?? [] as $u) {
                    if (! empty($u['name']) && (float) ($u['factor'] ?? 0) > 0) {
                        $material->units()->create(['name' => $u['name'], 'factor' => (float) $u['factor']]);
                    }
                }
            }
        });

        $this->info('Done: '.Material::withoutGlobalScopes()->where('tenant_id', $id)->count()." materials for {$tenant->name}.");

        return self::SUCCESS;
    }
}
