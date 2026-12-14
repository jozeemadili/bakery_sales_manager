<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Sale;
use App\Models\Station;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Running expenses: who may record them, tenant isolation and the profit & loss report. */
class ExpenseTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Station $station;

    protected function setUp(): void
    {
        parent::setUp();
        $tenant = Tenant::create(['name' => 'Iris Bakery', 'slug' => 'iris', 'status' => 'active']);
        $this->owner = User::create(['tenant_id' => $tenant->id, 'name' => 'Owner', 'email' => 'o@x.test', 'role' => 'owner', 'password' => 'secret123']);
        $this->actingAs($this->owner);
        $this->station = Station::create(['name' => 'Main shop']);
    }

    public function test_owner_records_edits_and_deletes_an_expense(): void
    {
        $this->get('/app/expenses')->assertOk()->assertSee(__('Record an expense'));

        $this->post('/app/expenses', [
            'date' => today()->toDateString(), 'category' => 'electricity', 'description' => 'LUKU', 'amount' => 200000, 'method' => 'mpesa',
        ])->assertSessionHasNoErrors();

        $expense = Expense::firstOrFail();
        $this->assertSame($this->owner->id, $expense->user_id);
        $this->assertSame($this->owner->tenant_id, $expense->tenant_id);
        $this->get('/app/expenses')->assertSee('LUKU')->assertSee('200,000');

        $this->put("/app/expenses/{$expense->id}", [
            'date' => today()->toDateString(), 'category' => 'water', 'amount' => 50000, 'method' => 'cash', 'station_id' => $this->station->id,
        ])->assertRedirect('/app/expenses');
        $this->assertSame('water', $expense->fresh()->category);
        $this->assertEquals(50000, $expense->fresh()->amount);

        $this->delete("/app/expenses/{$expense->id}")->assertSessionHasNoErrors();
        $this->assertSame(0, Expense::count());
    }

    public function test_bad_input_is_rejected(): void
    {
        $this->post('/app/expenses', ['date' => today()->addDay()->toDateString(), 'category' => 'party', 'amount' => 0, 'method' => 'gold'])
            ->assertSessionHasErrors(['date', 'category', 'amount', 'method']);
    }

    public function test_attendant_cannot_see_expenses(): void
    {
        $seller = User::create(['tenant_id' => $this->owner->tenant_id, 'name' => 'Seller', 'email' => 's@x.test', 'role' => 'attendant', 'password' => 'secret123']);
        $this->actingAs($seller)->get('/app/expenses')->assertForbidden();
    }

    public function test_other_bakery_cannot_touch_an_expense(): void
    {
        $expense = Expense::create(['date' => today(), 'category' => 'rent', 'amount' => 300000, 'method' => 'bank']);

        $other = Tenant::create(['name' => 'Other', 'slug' => 'other', 'status' => 'active']);
        $intruder = User::create(['tenant_id' => $other->id, 'name' => 'X', 'email' => 'x@x.test', 'role' => 'owner', 'password' => 'secret123']);
        $this->actingAs($intruder);

        $this->get('/app/expenses')->assertDontSee('300,000');
        $this->get("/app/expenses/{$expense->id}/edit")->assertNotFound();
        $this->delete("/app/expenses/{$expense->id}")->assertNotFound();
        $this->assertSame(1, Expense::withoutGlobalScopes()->count());
    }

    public function test_profit_and_loss_takes_away_expenses(): void
    {
        Sale::create(['reference' => 'S-1', 'date' => today(), 'station_id' => $this->station->id, 'user_id' => $this->owner->id, 'subtotal' => 100000, 'total' => 100000, 'paid' => 100000, 'cost' => 40000]);
        Expense::create(['date' => today(), 'category' => 'electricity', 'amount' => 15000, 'method' => 'cash']);
        Expense::create(['date' => today(), 'category' => 'salaries', 'amount' => 25000, 'method' => 'cash']);
        Expense::create(['date' => today()->subMonths(2), 'category' => 'rent', 'amount' => 999999, 'method' => 'cash']); // outside the period

        $res = $this->get('/app/reports?tab=pnl&from='.today()->startOfMonth()->toDateString().'&to='.today()->toDateString())->assertOk();
        $res->assertSee(__('Net profit'));

        $csv = $this->get('/app/reports?tab=pnl&export=csv&from='.today()->startOfMonth()->toDateString().'&to='.today()->toDateString())->streamedContent();
        $this->assertStringContainsString('"'.__('Gross profit').'",60000', $csv);
        $this->assertStringContainsString('"'.__('Total expenses').'",-40000', $csv);
        $this->assertStringContainsString('"'.__('Net profit').'",20000', $csv);
    }
}
