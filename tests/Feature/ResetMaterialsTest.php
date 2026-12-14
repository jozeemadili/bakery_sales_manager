<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Station;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResetMaterialsTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Material $flour;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Iris Bakery', 'slug' => 'iris-bakery', 'status' => 'active']);
        $owner = User::create(['tenant_id' => $this->tenant->id, 'name' => 'Owner', 'email' => 'o@x.test', 'role' => 'owner', 'password' => 'secret123']);
        $this->actingAs($owner);
        $this->flour = Material::create(['name' => 'Ngano H.B.F', 'base_unit' => 'kg']);
        $this->flour->units()->create(['name' => 'Bag 2', 'factor' => 25]);
        $bread = Product::create(['name' => 'Bread', 'default_price' => 1000, 'is_active' => true, 'show_on_website' => true]);
        $bread->recipe()->create(['yield_qty' => 10])->items()->create(['material_id' => $this->flour->id, 'qty' => 1]);

        $this->post('/app/receipts', ['date' => today()->toDateString(), 'items' => [['material_id' => $this->flour->id, 'unit' => 'Bag 2', 'qty' => 2, 'unit_price' => 50000]]])->assertSessionHasNoErrors();
        $this->post('/app/batches', ['date' => today()->toDateString(), 'outputs' => [['product_id' => $bread->id, 'qty' => 10, 'waste_qty' => 0]], 'inputs' => [['material_id' => $this->flour->id, 'qty' => 1]]]);

        // Another bakery that must not be touched.
        $other = Tenant::create(['name' => 'Other', 'slug' => 'other', 'status' => 'active']);
        $m = new Material(['name' => 'Their flour', 'base_unit' => 'kg']);
        $m->tenant_id = $other->id;
        $m->save();

        file_put_contents($this->file(), json_encode([
            ['name' => 'Ngano H.B.F', 'base_unit' => 'kg', 'units' => [['name' => 'Mfuko', 'factor' => 25]]],
            ['name' => 'Chumvi', 'base_unit' => 'g', 'units' => [['name' => 'Pakiti', 'factor' => 500], ['name' => 'Box', 'factor' => 15000]]],
            ['name' => 'Amira', 'base_unit' => 'g', 'units' => [['name' => 'Pakiti', 'factor' => null]]],
        ]));
    }

    private function file(): string
    {
        return sys_get_temp_dir().'/reset-materials-test.json';
    }

    public function test_it_wipes_test_data_and_loads_the_clean_list(): void
    {
        $this->artisan('app:reset-materials', ['tenant' => 'iris-bakery', 'file' => $this->file(), '--force' => true])->assertSuccessful();

        $mine = Material::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->with('units')->orderBy('name')->get();
        $this->assertSame(['Amira', 'Chumvi', 'Ngano H.B.F'], $mine->pluck('name')->all());
        $this->assertEquals(0, $mine->sum('stock_qty'));
        $this->assertSame(['Pakiti' => 500.0, 'Box' => 15000.0], $mine[1]->units->mapWithKeys(fn ($u) => [$u->name => (float) $u->factor])->all());
        $this->assertCount(0, $mine[0]->units); // unknown pack size is skipped

        $this->assertDatabaseCount('material_receipts', 0);
        $this->assertDatabaseCount('production_batches', 0);
        $this->assertDatabaseMissing('stock_movements', ['tenant_id' => $this->tenant->id, 'item_type' => 'material']);
        $this->assertEquals(0, Product::first()->kitchen_stock);
        $this->assertSame(1, Material::withoutGlobalScopes()->where('name', 'Their flour')->count());
    }

    public function test_it_refuses_when_the_bakery_is_trading(): void
    {
        $station = Station::create(['name' => 'Shop']);
        Sale::create(['reference' => 'S-1', 'date' => today(), 'station_id' => $station->id, 'user_id' => auth()->id(), 'subtotal' => 1, 'total' => 1, 'paid' => 1, 'cost' => 0]);

        $this->artisan('app:reset-materials', ['tenant' => 'iris-bakery', 'file' => $this->file(), '--force' => true])->assertFailed();
        $this->assertSame(1, Material::where('name', 'Ngano H.B.F')->count());
        $this->assertDatabaseCount('material_receipts', 1);
    }

    public function test_the_iris_list_loads(): void
    {
        $this->artisan('app:reset-materials', ['tenant' => 'iris-bakery', 'file' => base_path('database/data/iris-materials.json'), '--force' => true])->assertSuccessful();
        $this->assertSame(55, Material::withoutGlobalScopes()->where('tenant_id', $this->tenant->id)->count());
        $this->assertEquals(12000, Material::where('name', 'Baking Powder')->first()->units()->where('name', 'Box')->value('factor'));
    }

    public function test_with_sales_wipes_test_trading_but_keeps_station_prices(): void
    {
        $station = Station::create(['name' => 'Shop']);
        $bread = Product::first();
        $station->stocks()->create(['product_id' => $bread->id, 'qty' => 22, 'price' => 1200]);
        $sale = Sale::create(['reference' => 'S-1', 'date' => today(), 'station_id' => $station->id, 'user_id' => auth()->id(), 'subtotal' => 1, 'total' => 1, 'paid' => 1, 'cost' => 0]);
        $sale->items()->create(['product_id' => $bread->id, 'qty' => 1, 'price' => 1, 'total' => 1, 'unit_cost' => 0]);

        $this->artisan('app:reset-materials', ['tenant' => 'iris-bakery', 'file' => $this->file(), '--with-sales' => true, '--force' => true])->assertSuccessful();

        $this->assertDatabaseCount('sales', 0);
        $this->assertDatabaseCount('sale_items', 0);
        $this->assertDatabaseHas('station_stocks', ['station_id' => $station->id, 'qty' => 0, 'price' => 1200]);
        $this->assertDatabaseMissing('stock_movements', ['tenant_id' => $this->tenant->id]);
        $this->assertSame(3, Material::count());
    }
}
