<?php

namespace App\Console\Commands;

use App\Models\Material;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\Tenant;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Load recipes for a bakery from JSON: [{product, yield, items: [[material name, qty in base unit], ...]}].
 * Products are matched by name (case-insensitive) or created with price 0 and hidden from the website;
 * an existing recipe of that product is replaced. Every material must already exist, or nothing is saved.
 */
#[Signature('app:import-recipes {tenant : Bakery slug} {file : JSON list of recipes}')]
#[Description("Create or replace a bakery's recipes (and missing products) from a JSON file")]
class ImportRecipes extends Command
{
    public function handle(): int
    {
        $tenant = Tenant::where('slug', $this->argument('tenant'))->first();
        $list = json_decode((string) @file_get_contents($this->argument('file')), true);
        if (! $tenant || ! is_array($list) || $list === []) {
            $this->error($tenant ? 'Could not read recipes from '.$this->argument('file') : 'No bakery with slug '.$this->argument('tenant'));

            return self::FAILURE;
        }

        $id = $tenant->id;
        $materials = Material::withoutGlobalScopes()->where('tenant_id', $id)->get()->keyBy(fn ($m) => mb_strtolower($m->name));
        $missing = collect($list)->flatMap(fn ($r) => collect($r['items'] ?? [])->pluck(0))
            ->unique()->reject(fn ($n) => $materials->has(mb_strtolower((string) $n)))->values();
        if ($missing->isNotEmpty()) {
            $this->error('Missing materials: '.$missing->join(', '));

            return self::FAILURE;
        }

        $created = 0;
        DB::transaction(function () use ($list, $id, $materials, &$created) {
            foreach ($list as $r) {
                $product = Product::withoutGlobalScopes()->where('tenant_id', $id)->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($r['product']))])->first();
                if (! $product) {
                    $product = new Product(['name' => trim($r['product']), 'unit' => 'pcs', 'default_price' => 0, 'is_active' => true, 'show_on_website' => false]);
                    $product->tenant_id = $id;
                    $product->save();
                    $created++;
                }

                $recipe = Recipe::withoutGlobalScopes()->firstOrNew(['product_id' => $product->id]);
                $recipe->tenant_id = $id;
                $recipe->yield_qty = max(1, (float) ($r['yield'] ?? 1));
                $recipe->save();
                $recipe->items()->delete();
                foreach ($r['items'] as [$name, $qty]) {
                    $recipe->items()->create(['material_id' => $materials[mb_strtolower($name)]->id, 'qty' => (float) $qty]);
                }
                $this->line(sprintf('  %-18s %2d ingredients, batch gives %s', $product->name, count($r['items']), $recipe->yield_qty));
            }
        });

        $this->info(count($list)." recipes saved for {$tenant->name} ($created new products).");

        return self::SUCCESS;
    }
}
