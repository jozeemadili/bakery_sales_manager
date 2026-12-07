<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates the platform super admin and (outside production) a demo bakery.
     * Passwords come from .env: SUPERADMIN_EMAIL / SUPERADMIN_PASSWORD, DEMO_OWNER_PASSWORD.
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
            'tagline' => 'Imeokwa leo, kwa ajili yako',
            'hero_title' => 'Demo Bakery',
            'hero_subtitle' => 'Maandazi, kababu, kachori na mikate safi kila asubuhi.',
            'phone' => '0700000000',
            'whatsapp' => '0700000000',
            'email' => 'info@demo-bakery.test',
            'address' => 'Kariakoo, Dar es Salaam',
            'map_query' => 'Kariakoo, Dar es Salaam',
            'opening_hours' => 'Kila siku, 5:30 asubuhi - 3:00 usiku',
        ]);

        User::updateOrCreate(
            ['email' => 'owner@demo-bakery.test'],
            ['tenant_id' => $tenant->id, 'name' => 'Demo Owner', 'role' => 'owner',
                'password' => env('DEMO_OWNER_PASSWORD', 'password')],
        );
    }
}
