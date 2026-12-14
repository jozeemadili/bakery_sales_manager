<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportRecipesTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tenant = Tenant::create(['name' => 'Iris Bakery', 'slug' => 'iris-bakery', 'status' => 'active']);
        $this->actingAs(User::create(['tenant_id' => $this->tenant->id, 'name' => 'O', 'email' => 'o@x.test', 'role' => 'owner', 'password' => 'secret123']));
        $this->artisan('app:reset-materials', ['tenant' => 'iris-bakery', 'file' => base_path('database/data/iris-materials.json'), '--force' => true])->assertSuccessful();
    }

    public function test_iris_recipes_load_and_reuse_existing_products(): void
    {
        $existing = Product::create(['name' => 'maandazi', 'default_price' => 200, 'is_active' => true, 'show_on_website' => true]);

        $this->artisan('app:import-recipes', ['tenant' => 'iris-bakery', 'file' => base_path('database/data/iris-recipes.json')])->assertSuccessful();

        $this->assertSame(9, Product::count());
        $this->assertEquals(200, $existing->fresh()->default_price);
        $this->assertSame(10, $existing->recipe->items()->count());
        $soft = Product::where('name', 'Soft Bread')->first();
        $this->assertFalse($soft->show_on_website);
        $flour = Material::where('name', 'Ngano H.B.F')->first();
        $this->assertEquals(25, $soft->recipe->items()->where('material_id', $flour->id)->value('qty'));

        // Running it again replaces, it does not duplicate.
        $this->artisan('app:import-recipes', ['tenant' => 'iris-bakery', 'file' => base_path('database/data/iris-recipes.json')])->assertSuccessful();
        $this->assertSame(9, Product::count());
        $this->assertSame(9, $soft->recipe()->first()->items()->count());
    }

    public function test_it_saves_nothing_when_a_material_is_missing(): void
    {
        $file = sys_get_temp_dir().'/bad-recipes.json';
        file_put_contents($file, json_encode([['product' => 'Bun', 'yield' => 10, 'items' => [['Ngano H.B.F', 1], ['Unicorn dust', 2]]]]));

        $this->artisan('app:import-recipes', ['tenant' => 'iris-bakery', 'file' => $file])->assertFailed();
        $this->assertSame(0, Product::count());
    }
}
