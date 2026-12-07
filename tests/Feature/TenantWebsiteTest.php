<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantWebsiteTest extends TestCase
{
    use RefreshDatabase;

    private function owner(array $tenant = []): User
    {
        $t = Tenant::create($tenant + ['name' => 'Neema Bakery', 'slug' => 'neema', 'status' => 'trial', 'trial_ends_at' => now()->addDays(5)]);

        return User::create(['tenant_id' => $t->id, 'name' => 'Owner', 'email' => uniqid().'@x.test', 'role' => 'owner', 'password' => 'secret123']);
    }

    public function test_bakery_can_register_and_gets_trial(): void
    {
        $this->post('/register', [
            'bakery_name' => 'Mama Neema Bakery', 'name' => 'Neema', 'phone' => '0712345678',
            'email' => 'neema@example.test', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(route('settings.branding.edit'));

        $tenant = Tenant::firstWhere('slug', 'mama-neema-bakery');
        $this->assertSame('trial', $tenant->status);
        $this->assertSame('owner', $tenant->users()->first()->role);
    }

    public function test_owner_updates_branding_and_uploads_images_shown_on_website(): void
    {
        Storage::fake('public');
        $owner = $this->owner();

        $this->actingAs($owner)->put('/app/settings/branding', [
            'name' => 'Neema Bakery', 'primary_color' => '#AA3300', 'secondary_color' => '#221100',
            'phone' => '0712345678', 'whatsapp' => '0712345678', 'address' => 'Sinza, Dar',
            'logo' => UploadedFile::fake()->image('logo.png'), 'website_enabled' => 1,
            'currency' => 'TSh', 'attendant_max_discount' => 10, 'default_locale' => 'en',
        ])->assertSessionHasNoErrors();

        $this->actingAs($owner)->post('/app/settings/website', [
            'section' => 'product', 'title' => 'Maandazi', 'price' => 'TSh 200',
            'images' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertSessionHasNoErrors();

        $tenant = $owner->tenant->fresh();
        $this->assertSame('#aa3300', $tenant->primary_color);
        Storage::disk('public')->assertExists($tenant->logo_path);

        $this->get('/b/neema')->assertOk()
            ->assertSee('--blue: #aa3300', false)
            ->assertSee('Maandazi')->assertSee('TSh 200')
            ->assertSee('wa.me/255712345678', false)
            ->assertSee('Sinza, Dar');
    }

    public function test_user_cannot_touch_another_bakerys_images(): void
    {
        Storage::fake('public');
        $a = $this->owner();
        $b = User::create(['tenant_id' => Tenant::create(['name' => 'Other', 'slug' => 'other'])->id, 'name' => 'B', 'email' => 'b@x.test', 'role' => 'owner', 'password' => 'secret123']);
        $img = $a->tenant->images()->create(['section' => 'gallery', 'path' => 'x.jpg']);

        $this->actingAs($b)->delete("/app/settings/website/{$img->id}")->assertNotFound();
        $this->assertModelExists($img);
    }

    public function test_attendant_cannot_open_settings_and_suspended_bakery_is_hidden(): void
    {
        $owner = $this->owner();
        $attendant = User::create(['tenant_id' => $owner->tenant_id, 'name' => 'A', 'email' => 'a@x.test', 'role' => 'attendant', 'password' => 'secret123']);

        $this->actingAs($attendant)->get('/app/settings/branding')->assertForbidden();

        $owner->tenant->update(['status' => 'suspended']);
        $this->get('/b/neema')->assertNotFound();
        $this->actingAs($owner)->get('/app')->assertRedirect(route('login'));
    }

    public function test_super_admin_manages_tenants(): void
    {
        $owner = $this->owner();
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@x.test', 'role' => 'super_admin', 'password' => 'secret123']);

        $this->actingAs($admin)->get('/admin/tenants')->assertOk()->assertSee('Neema Bakery');
        $this->actingAs($admin)->put("/admin/tenants/{$owner->tenant_id}", ['status' => 'active'])->assertSessionHasNoErrors();
        $this->assertSame('active', $owner->tenant->fresh()->status);
        $this->actingAs($owner)->get('/admin/tenants')->assertForbidden();
    }

    public function test_public_pages_render(): void
    {
        $this->owner();
        $this->get('/')->assertOk()->assertSee('Neema Bakery');
        $this->get('/b/neema')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }
}
