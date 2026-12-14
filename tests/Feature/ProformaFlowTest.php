<?php

namespace Tests\Feature;

use App\Http\Controllers\DayClosingController;
use App\Models\Customer;
use App\Models\DayClosing;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Station;
use App\Models\StationStock;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** POS -> proforma -> customer agrees -> invoice (stock out, debt) -> payments -> day closing shows money outside. */
class ProformaFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $seller;

    private Station $station;

    private Product $bread;

    private Customer $hotel;

    protected function setUp(): void
    {
        parent::setUp();
        $tenant = Tenant::create(['name' => 'Iris Bakery', 'slug' => 'iris', 'status' => 'active']);
        $this->owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'email' => 'o@x.test', 'role' => 'owner', 'password' => 'secret123']);
        $this->seller = User::create(['tenant_id' => $tenant->id, 'name' => 'Asha', 'email' => 's@x.test', 'role' => 'attendant', 'password' => 'secret123']);
        $this->actingAs($this->owner);
        $this->station = Station::create(['name' => 'Main shop']);
        $this->seller->stations()->attach($this->station);
        $this->bread = Product::create(['name' => 'Soft Bread', 'default_price' => 1500, 'is_active' => true, 'show_on_website' => false]);
        StationStock::create(['station_id' => $this->station->id, 'product_id' => $this->bread->id, 'qty' => 50, 'unit_cost' => 900]);
        $this->hotel = Customer::create(['name' => 'Bahari Hotel', 'phone' => '0712']);
    }

    private function proforma(int $qty = 20): Invoice
    {
        $this->actingAs($this->seller)->postJson("/app/pos/{$this->station->id}", [
            'mode' => 'invoice', 'customer_id' => $this->hotel->id, 'notes' => 'Saturday order',
            'items' => [['product_id' => $this->bread->id, 'qty' => $qty]],
        ])->assertOk()->assertJsonPath('mode', 'invoice');

        return Invoice::withDrafts()->latest('id')->first();
    }

    private function stock(): float
    {
        return (float) StationStock::where('station_id', $this->station->id)->value('qty');
    }

    public function test_pos_invoice_is_a_proforma_until_the_customer_agrees(): void
    {
        $inv = $this->proforma();
        $this->assertSame('proforma', $inv->status);
        $this->assertEquals(30000, $inv->total);
        $this->assertEquals(50, $this->stock(), 'a proforma takes nothing from stock');
        $this->assertEquals(0, $this->hotel->balance(), 'a proforma is not debt');
        $this->assertSame(0, Invoice::count(), 'reports and dashboard do not see it');
        $this->get("/app/invoices/{$inv->id}")->assertOk()->assertSee('PROFORMA INVOICE')->assertSee('confirm');

        // Paying a proforma is refused.
        $this->post("/app/invoices/{$inv->id}/payments", ['amount' => 100, 'method' => 'cash', 'date' => today()->toDateString()])->assertSessionHasErrors('amount');

        // Customer agrees: stock leaves, debt starts, invoice is dated today.
        $this->post("/app/invoices/{$inv->id}/confirm")->assertSessionHasNoErrors();
        $inv->refresh();
        $this->assertSame('unpaid', $inv->status);
        $this->assertEquals(30, $this->stock());
        $this->assertEquals(18000, $inv->cost);
        $this->assertEquals($this->seller->id, $inv->confirmed_by);
        $this->assertEquals(30000, $this->hotel->balance());
        $this->assertDatabaseHas('stock_movements', ['type' => 'invoice', 'qty' => -20]);
    }

    public function test_payments_reduce_the_debt_and_show_who_received_them(): void
    {
        $inv = $this->proforma();
        $this->post("/app/invoices/{$inv->id}/confirm");

        $this->post("/app/invoices/{$inv->id}/payments", ['amount' => 10000, 'method' => 'mpesa', 'reference' => 'QX12AB', 'date' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame('partial', $inv->fresh()->status);
        $this->assertEquals(20000, $this->hotel->balance());

        $this->get("/app/invoices/{$inv->id}")->assertOk()->assertSee('QX12AB')->assertSee('received by Asha');
        $this->post("/app/invoices/{$inv->id}/payments", ['amount' => 25000, 'method' => 'cash', 'date' => today()->toDateString()])->assertSessionHasErrors('amount');
        $this->post("/app/invoices/{$inv->id}/payments", ['amount' => 20000, 'method' => 'bank', 'reference' => 'CRDB-77', 'date' => today()->toDateString()]);
        $this->assertSame('paid', $inv->fresh()->status);
        $this->assertEquals(0, $this->hotel->balance());
    }

    public function test_cancelled_proforma_takes_nothing_and_numbers_never_repeat(): void
    {
        $first = $this->proforma();
        $this->post("/app/invoices/{$first->id}/cancel")->assertSessionHasNoErrors();
        $this->assertSame('cancelled', $first->fresh()->status);
        $this->post("/app/invoices/{$first->id}/confirm")->assertStatus(422);

        $second = $this->proforma(5);
        $this->assertNotSame($first->reference, $second->reference);
        $this->assertEquals(50, $this->stock());
    }

    public function test_confirm_fails_cleanly_when_stock_ran_out(): void
    {
        $inv = $this->proforma(40);
        StationStock::where('station_id', $this->station->id)->update(['qty' => 10]);
        $this->post("/app/invoices/{$inv->id}/confirm")->assertSessionHasErrors('stock');
        $this->assertSame('proforma', $inv->fresh()->status);
        $this->assertEquals(10, $this->stock());
    }

    public function test_pos_invoice_needs_a_customer(): void
    {
        $this->actingAs($this->seller)->postJson("/app/pos/{$this->station->id}", [
            'mode' => 'invoice', 'items' => [['product_id' => $this->bread->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors('customer_id');
    }

    public function test_customer_page_and_day_closing_show_sales_profit_and_money_outside(): void
    {
        // Cash sale to the hotel: 2 x 1500.
        $this->actingAs($this->seller)->postJson("/app/pos/{$this->station->id}", [
            'customer_id' => $this->hotel->id, 'items' => [['product_id' => $this->bread->id, 'qty' => 2]],
            'payments' => [['method' => 'cash', 'amount' => 5000]],
        ])->assertOk()->assertJsonPath('change', 2000);
        $inv = $this->proforma(10);
        $this->post("/app/invoices/{$inv->id}/confirm");
        $this->post("/app/invoices/{$inv->id}/payments", ['amount' => 6000, 'method' => 'cash', 'date' => today()->toDateString()]);
        $this->proforma(4); // still waiting

        $this->actingAs($this->owner)->get("/app/customers/{$this->hotel->id}")->assertOk()
            ->assertSee('TSh 18,000')          // bought: 3,000 cash + 15,000 invoice
            ->assertSee('TSh 7,200')           // profit: 18,000 - 12 x 900
            ->assertSee('TSh 9,000')           // owes
            ->assertSee('Receive payment');
        $this->get("/app/customers/{$this->hotel->id}?tab=sales")->assertOk()->assertSee('SAL-00001');

        $summary = app(DayClosingController::class)->invoiceSummary($this->station->id, today()->toDateString());
        $this->assertSame(1, $summary['issued_count']);
        $this->assertEquals(15000, $summary['issued_total']);
        $this->assertEquals(9000, $summary['issued_unpaid']);
        $this->assertEquals(6000, $summary['collected']);
        $this->assertSame(1, $summary['proforma_count']);
        $this->assertEquals(9000, $summary['outstanding']);

        $this->actingAs($this->seller)->get("/app/closings/create?station_id={$this->station->id}")->assertOk()->assertSee('Money outside');
        $this->post('/app/closings', ['station_id' => $this->station->id, 'counted_cash' => 9000, 'items' => [$this->bread->id => ['counted' => 38]]])->assertSessionHasNoErrors();
        $this->assertEquals(9000, DayClosing::first()->invoice_summary['outstanding']);
    }
}
