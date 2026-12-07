<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per bakery (subscriber). Branding + public website content live here.
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('status')->default('trial'); // trial | active | suspended
            $table->timestamp('trial_ends_at')->nullable();

            // Branding
            $table->string('logo_path')->nullable();
            $table->string('primary_color', 7)->default('#b5651d');
            $table->string('secondary_color', 7)->default('#3b2314');

            // Contact details
            $table->string('phone')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('map_query')->nullable();
            $table->string('opening_hours')->nullable();
            $table->string('facebook')->nullable();
            $table->string('instagram')->nullable();
            $table->string('tiktok')->nullable();

            // Website text
            $table->string('tagline')->nullable();
            $table->string('hero_title')->nullable();
            $table->text('hero_subtitle')->nullable();
            $table->text('about')->nullable();
            $table->boolean('website_enabled')->default(true);

            $table->timestamps();
        });

        // Pictures the bakery uploads for its single-page website.
        Schema::create('tenant_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('section'); // hero | about | product | gallery
            $table->string('path');
            $table->string('title')->nullable();
            $table->string('caption')->nullable();
            $table->string('price')->nullable(); // display text, e.g. "TSh 500"
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['tenant_id', 'section']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('role')->default('owner')->after('email'); // see App\Models\User::ROLES
            $table->string('phone')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tenant_id');
            $table->dropColumn(['role', 'phone', 'is_active']);
        });
        Schema::dropIfExists('tenant_images');
        Schema::dropIfExists('tenants');
    }
};
