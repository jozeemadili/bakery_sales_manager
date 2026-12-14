<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DayClosing;
use App\Models\Dispatch;
use App\Models\Invoice;
use App\Models\Material;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Station;
use App\Models\StationStock;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Whole day of a bakery: materials in -> production -> dispatch -> POS + invoice -> day closing -> reports. */
class BakeryFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $seller;

    private Station $station;

    private Material $flour;

    private Product $maandazi;

    protected function setUp(): void
    {
        parent::setUp();
        $tenant = Tenant::create(['name' => 'Iris Bakery', 'slug' => 'iris', 'status' => 'active']);
        $this->owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'email' => 'o@x.test', 'role' => 'owner', 'password' => 'secret123']);
        $this->seller = User::create(['tenant_id' => $tenant->id, 'name' => 'Seller', 'email' => 's@x.test', 'role' => 'attendant', 'password' => 'secret123']);

        $this->actingAs($this->owner);
        $this->station = Station::create(['name' => 'Main shop']);
        $this->seller->stations()->attach($this->station);
        $this->flour = Material::create(['name' => 'Wheat flour', 'base_unit' => 'kg', 'reorder_level' => 10]);
        $this->flour->units()->create(['name' => 'Bag 50 kg', 'factor' => 50]);
        $this->maandazi = Product::create(['name' => 'Maandazi', 'default_price' => 200, 'is_active' => true, 'show_on_website' => true, 'description' => 'Soft and sweet']);
        $recipe = $this->maandazi->recipe()->create(['yield_qty' => 100]);
        $recipe->items()->create(['material_id' => $this->flour->id, 'qty' => 10]);
    }

    public function test_full_day_from_materials_to_closing(): void
    {
        // 1. Receive 2 bags of 50 kg at 100,000 each -> 100 kg at 2,000/kg.
        $this->post('/app/receipts', ['date' => today()->toDateString(), 'items' => [
            ['material_id' => $this->flour->id, 'unit' => 'Bag 50 kg', 'qty' => 2, 'unit_price' => 100000],
        ]])->assertSessionHasNoErrors();
        $this->flour->refresh();
        $this->assertEquals(100, $this->flour->stock_qty);
        $this->assertEquals(2000, $this->flour->avg_cost);

        // 2. Produce 100 maandazi from 10 kg flour -> 200 per piece.
        $this->post('/app/batches', ['date' => today()->toDateString(),
            'inputs' => [['material_id' => $this->flour->id, 'qty' => 10]],
            'outputs' => [['product_id' => $this->maandazi->id, 'qty' => 100, 'waste_qty' => 2]],
        ])->assertSessionHasNoErrors();
        $this->maandazi->refresh();
        $this->assertEquals(100, $this->maandazi->kitchen_stock);
        $this->assertEquals(200, $this->maandazi->avg_cost);
        $this->assertEquals(90, $this->flour->fresh()->stock_qty);

        // 3. Send 60 to the shop; the seller counts 58.
        $this->post('/app/dispatches', ['station_id' => $this->station->id, 'date' => today()->toDateString(),
            'items' => [['product_id' => $this->maandazi->id, 'qty' => 60]]])->assertSessionHasNoErrors();
        $this->assertEquals(40, $this->maandazi->fresh()->kitchen_stock);
        $dispatch = Dispatch::firstOrFail();

        $this->actingAs($this->seller)->put("/app/dispatches/{$dispatch->id}/receive", [
            'items' => [$dispatch->items->first()->id => ['qty_received' => 58]],
        ])->assertSessionHasNoErrors();
        $this->assertSame('discrepancy', $dispatch->fresh()->status);
        $this->assertEquals(58, $this->stationQty());

        // 4. POS: 10 pieces, 100 off the order, paid 2,000 cash -> 100 change.
        $this->actingAs($this->seller)->postJson("/app/pos/{$this->station->id}", [
            'items' => [['product_id' => $this->maandazi->id, 'qty' => 10]],
            'order_discount' => 100,
            'payments' => [['method' => 'cash', 'amount' => 2000]],
        ])->assertOk()->assertJsonStructure(['receipt_url']);
        $sale = Sale::firstOrFail();
        $this->assertEquals(1900, $sale->total);
        $this->assertEquals(100, $sale->change);
        $this->assertEquals(48, $this->stationQty());

        // A discount above the attendant limit (10%) is refused.
        $this->actingAs($this->seller)->postJson("/app/pos/{$this->station->id}", [
            'items' => [['product_id' => $this->maandazi->id, 'qty' => 5]],
            'order_discount' => 500,
            'payments' => [['method' => 'cash', 'amount' => 1000]],
        ])->assertStatus(422);

        // 5. Credit customer: invoice 20 pieces, pay 1,000 now and the rest later.
        $customer = Customer::create(['name' => 'Upendo School', 'credit_limit' => 0]);
        $this->actingAs($this->seller)->post('/app/invoices', [
            'station_id' => $this->station->id, 'customer_id' => $customer->id, 'date' => today()->toDateString(),
            'items' => [['product_id' => $this->maandazi->id, 'qty' => 20]],
            'payment_amount' => 1000, 'payment_method' => 'mpesa',
        ])->assertSessionHasNoErrors();
        $invoice = Invoice::firstOrFail();
        $this->assertEquals(4000, $invoice->total);
        $this->assertSame('partial', $invoice->status);
        $this->assertEquals(28, $this->stationQty());

        $this->actingAs($this->seller)->post("/app/invoices/{$invoice->id}/payments", ['amount' => 3000, 'method' => 'cash', 'date' => today()->toDateString()])
            ->assertSessionHasNoErrors();
        $this->assertSame('paid', $invoice->fresh()->status);

        // 6. Close the day: 27 counted (1 missing), 5 back to the kitchen, 2 spoiled.
        $this->actingAs($this->seller)->post('/app/closings', [
            'station_id' => $this->station->id, 'counted_cash' => 4900,
            'items' => [$this->maandazi->id => ['counted' => 27, 'returned' => 5, 'wasted' => 2]],
        ])->assertSessionHasNoErrors();
        $this->assertEquals(20, $this->stationQty());
        $this->assertEquals(45, $this->maandazi->fresh()->kitchen_stock);
        $closing = DayClosing::firstOrFail();
        $this->assertEquals(4900, $closing->expected_cash); // 1,900 POS cash + 3,000 invoice cash
        $this->assertEquals(-1, $closing->items->first()->variance);

        // Closing twice the same day is refused.
        $this->actingAs($this->seller)->post('/app/closings', ['station_id' => $this->station->id, 'counted_cash' => 0])
            ->assertSessionHasErrors('station_id');

        // 7. Pages and reports render.
        $this->actingAs($this->seller)->get("/app/closings/{$closing->id}")->assertOk()->assertSee('Main shop');
        $this->actingAs($this->seller)->get("/app/sales/{$sale->id}")->assertOk();
        foreach (['sales', 'products', 'production', 'stock', 'invoices'] as $tab) {
            $this->actingAs($this->owner)->get("/app/reports?tab=$tab")->assertOk();
        }
        $this->actingAs($this->owner)->get('/app/reports?tab=sales&export=csv')->assertOk();
        $this->actingAs($this->seller)->get('/app/reports')->assertForbidden();
    }

    public function test_every_menu_page_opens_for_the_owner(): void
    {
        foreach (['/app', '/app/materials', '/app/receipts', '/app/receipts/create', '/app/suppliers', '/app/products', '/app/products/create',
            "/app/products/{$this->maandazi->id}/recipe", '/app/batches', '/app/batches/create', '/app/kitchen', '/app/dispatches', '/app/dispatch/new',
            '/app/pos', "/app/pos/{$this->station->id}", '/app/sales', '/app/stations', "/app/stations/{$this->station->id}/stock",
            '/app/customers', '/app/invoices', '/app/invoices/create', '/app/closings', "/app/closings/create?station_id={$this->station->id}",
            '/app/reports', '/app/users', '/app/users/create', '/app/settings/branding', '/app/settings/website'] as $url) {
            $this->assertContains($this->get($url)->getStatusCode(), $url === '/app/pos' ? [200, 302] : [200], $url);
        }
    }

    public function test_seller_cannot_use_a_station_they_are_not_assigned_to(): void
    {
        $other = Station::create(['name' => 'Other kiosk']);
        $this->actingAs($this->seller)->get("/app/pos/{$other->id}")->assertForbidden();
    }

    public function test_website_shows_products_and_switches_language(): void
    {
        $this->get('/b/iris')->assertOk()->assertSee('Maandazi')->assertSee('Soft and sweet')->assertSee('TSh 200')->assertSee('Our products');
        $this->get('/lang/sw')->assertRedirect();
        $this->get('/b/iris')->assertOk()->assertSee('Bidhaa zetu');
    }

    public function test_quick_add_returns_json_for_dropdowns(): void
    {
        $this->postJson('/app/suppliers', ['name' => 'Azam Depot', 'phone' => '0711'])->assertOk()->assertJsonPath('name', 'Azam Depot');
        $this->postJson('/app/materials', ['name' => 'Sugar', 'base_unit' => 'kg', 'units' => [['name' => 'Bag 50 kg', 'factor' => 50]]])
            ->assertOk()->assertJsonPath('label', 'Sugar (kg)')->assertJsonPath('units.1.name', 'g')->assertJsonPath('units.2.factor', 50);
        $this->postJson('/app/customers', ['name' => 'Upendo'])->assertOk()->assertJsonPath('name', 'Upendo');
        $this->postJson('/app/materials', ['name' => ''])->assertStatus(422);
        $this->actingAs($this->seller)->postJson('/app/suppliers', ['name' => 'X'])->assertForbidden();
    }

    private function stationQty(): float
    {
        return (float) StationStock::where(['station_id' => $this->station->id, 'product_id' => $this->maandazi->id])->value('qty');
    }
}
