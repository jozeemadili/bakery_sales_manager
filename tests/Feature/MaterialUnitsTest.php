<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Materials stored in kg (or L) can be entered in g (or ml) in recipes and production. */
class MaterialUnitsTest extends TestCase
{
    use RefreshDatabase;

    private Material $prestige;

    private Product $cake;

    protected function setUp(): void
    {
        parent::setUp();
        $tenant = Tenant::create(['name' => 'Iris Bakery', 'slug' => 'iris', 'status' => 'active']);
        $this->actingAs(User::create(['tenant_id' => $tenant->id, 'name' => 'O', 'email' => 'o@x.test', 'role' => 'owner', 'password' => 'secret123']));
        $this->prestige = Material::create(['name' => 'Prestige', 'base_unit' => 'kg']);
        $this->prestige->units()->create(['name' => 'Ndoo', 'factor' => 10]);
        $this->cake = Product::create(['name' => 'Cake', 'default_price' => 500, 'is_active' => true, 'show_on_website' => false]);
    }

    public function test_unit_options_include_metric_sibling_and_packs(): void
    {
        $this->assertSame(['kg', 'g', 'Ndoo'], collect($this->prestige->load('units')->unitOptions())->pluck('name')->all());
        $this->assertEquals(0.001, $this->prestige->factorFor('g'));
        $this->assertNull($this->prestige->factorFor('ml'));
        $this->assertSame([250.0, 'g'], $this->prestige->friendly(0.25));
        $this->assertSame([3.0, 'kg'], $this->prestige->friendly(3));
    }

    public function test_recipe_typed_in_grams_is_stored_in_kg(): void
    {
        $this->put("/app/products/{$this->cake->id}/recipe", ['yield_qty' => 10, 'items' => [['material_id' => $this->prestige->id, 'qty' => 150, 'unit' => 'g']]])
            ->assertSessionHasNoErrors();
        $this->assertEquals(0.15, $this->cake->recipe->items()->value('qty'));

        // The edit page shows it back as 150 g.
        $this->get("/app/products/{$this->cake->id}/recipe")->assertOk()->assertSee('value="150"', false)->assertSee('data-want="g"', false);
    }

    public function test_production_typed_in_grams_takes_kg_from_stock(): void
    {
        $this->post('/app/receipts', ['date' => today()->toDateString(), 'items' => [['material_id' => $this->prestige->id, 'unit' => 'Ndoo', 'qty' => 1, 'unit_price' => 75000]]])->assertSessionHasNoErrors();
        $this->assertEquals(10, $this->prestige->fresh()->stock_qty);

        $this->post('/app/batches', [
            'date' => today()->toDateString(),
            'outputs' => [['product_id' => $this->cake->id, 'qty' => 10, 'waste_qty' => 0]],
            'inputs' => [['material_id' => $this->prestige->id, 'qty' => 500, 'unit' => 'g']],
        ])->assertSessionHasNoErrors();

        $this->assertEquals(9.5, $this->prestige->fresh()->stock_qty);
        $this->assertDatabaseHas('batch_inputs', ['material_id' => $this->prestige->id, 'qty' => 0.5, 'line_cost' => 3750]);
    }

    public function test_unknown_unit_is_rejected(): void
    {
        $this->put("/app/products/{$this->cake->id}/recipe", ['yield_qty' => 10, 'items' => [['material_id' => $this->prestige->id, 'qty' => 1, 'unit' => 'ml']]])
            ->assertSessionHasErrors('items.0.unit');
    }
}
