<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Material;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Station;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Local/demo data only: a super admin and a demo bakery with materials, products, recipes and stations.
     * Passwords come from .env: SUPERADMIN_EMAIL / SUPERADMIN_PASSWORD, DEMO_OWNER_PASSWORD.
     * Plans are created by a migration, so they exist in production too.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->warn('Production: create the super admin with  php artisan app:make-super-admin you@example.com');

            return;
        }

        User::updateOrCreate(
            ['email' => env('SUPERADMIN_EMAIL', 'admin@bakery.test')],
            ['name' => 'Platform Admin', 'role' => 'super_admin', 'tenant_id' => null,
                'password' => env('SUPERADMIN_PASSWORD', 'password')],
        );

        $tenant = Tenant::updateOrCreate(['slug' => 'demo-bakery'], [
            'name' => 'Demo Bakery',
            'status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
            'plan_id' => Plan::where('name', 'Business')->value('id'),
            'tagline' => 'Baked today, for you',
            'hero_title' => 'Demo Bakery',
            'hero_subtitle' => 'Fresh maandazi, kababu, kachori and bread every morning.',
            'about' => 'A family bakery in the heart of Kariakoo. We bake every morning with good flour and clean oil, for families, offices, shops and parties.',
            'phone' => '0700000000',
            'whatsapp' => '0700000000',
            'email' => 'info@demo-bakery.test',
            'address' => 'Kariakoo, Dar es Salaam',
            'map_query' => 'Kariakoo, Dar es Salaam',
            'opening_hours' => 'Every day, 5:30 am - 9:00 pm',
        ]);

        $owner = User::updateOrCreate(['email' => 'owner@demo-bakery.test'],
            ['tenant_id' => $tenant->id, 'name' => 'Demo Owner', 'role' => 'owner', 'password' => env('DEMO_OWNER_PASSWORD', 'password')]);
        User::updateOrCreate(['email' => 'chef@demo-bakery.test'],
            ['tenant_id' => $tenant->id, 'name' => 'Demo Chef', 'role' => 'chef', 'password' => env('DEMO_OWNER_PASSWORD', 'password')]);
        $seller = User::updateOrCreate(['email' => 'seller@demo-bakery.test'],
            ['tenant_id' => $tenant->id, 'name' => 'Demo Seller', 'role' => 'attendant', 'password' => env('DEMO_OWNER_PASSWORD', 'password')]);

        // Tenant-scoped models take tenant_id from the signed-in user.
        auth()->setUser($owner);

        if (Product::exists()) {
            return;
        }

        $main = Station::create(['name' => 'Main shop', 'location' => 'Kariakoo']);
        $kiosk = Station::create(['name' => 'Kariakoo kiosk', 'location' => 'Kariakoo market']);
        $seller->stations()->sync([$main->id, $kiosk->id]);

        Supplier::create(['name' => 'Azam Flour Depot', 'phone' => '0711000000']);
        Customer::create(['name' => 'Upendo School canteen', 'phone' => '0722000000', 'credit_limit' => 500000]);

        $m = [];
        foreach ([
            ['Wheat flour', 'kg', 25, [['Bag 50 kg', 50], ['Bag 25 kg', 25]]],
            ['Sugar', 'kg', 10, [['Bag 50 kg', 50]]],
            ['Cooking oil', 'L', 10, [['Jerrycan 20 L', 20], ['Jerrycan 5 L', 5]]],
            ['Yeast', 'g', 500, [['Packet 500 g', 500]]],
            ['Eggs', 'pcs', 30, [['Tray 30', 30]]],
            ['Minced meat', 'kg', 2, []],
        ] as [$name, $unit, $reorder, $units]) {
            $m[$name] = Material::create(['name' => $name, 'base_unit' => $unit, 'reorder_level' => $reorder]);
            foreach ($units as [$uName, $factor]) {
                $m[$name]->units()->create(['name' => $uName, 'factor' => $factor]);
            }
        }

        $fried = ProductCategory::create(['name' => 'Fried snacks']);
        $bread = ProductCategory::create(['name' => 'Bread & buns']);
        foreach ([
            ['Maandazi', $fried, 200, 'Soft, lightly sweet East African doughnuts, fried fresh every morning.', 60, ['Wheat flour' => 2, 'Sugar' => 0.3, 'Cooking oil' => 1, 'Yeast' => 20]],
            ['Kababu', $fried, 500, 'Spiced minced-meat kebabs, crispy outside and juicy inside.', 40, ['Minced meat' => 2, 'Eggs' => 4, 'Cooking oil' => 1]],
            ['Kachori', $fried, 300, 'Golden potato balls with a crunchy coat and a touch of chilli.', 50, ['Wheat flour' => 0.5, 'Cooking oil' => 1]],
            ['Chapati', $bread, 300, 'Soft layered chapati, great with tea or stew.', 40, ['Wheat flour' => 3, 'Cooking oil' => 0.5]],
            ['Bread loaf', $bread, 2000, 'Fresh white bread loaf, baked daily.', 20, ['Wheat flour' => 10, 'Sugar' => 0.5, 'Yeast' => 100, 'Cooking oil' => 0.3]],
            ['Buns', $bread, 250, 'Sweet buns, a favourite with children.', 50, ['Wheat flour' => 3, 'Sugar' => 0.5, 'Yeast' => 40, 'Eggs' => 3]],
        ] as [$name, $cat, $price, $desc, $yield, $items]) {
            $p = Product::create(['name' => $name, 'category_id' => $cat->id, 'default_price' => $price, 'description' => $desc, 'is_active' => true, 'show_on_website' => true]);
            $recipe = $p->recipe()->create(['yield_qty' => $yield]);
            foreach ($items as $mat => $qty) {
                $recipe->items()->create(['material_id' => $m[$mat]->id, 'qty' => $qty]);
            }
        }

        auth()->forgetUser();
    }
}
