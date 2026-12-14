<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Running costs that are not materials: electricity, water, rent, salaries, transport...
        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('category', 40);
            $t->string('description')->nullable();
            $t->decimal('amount', 14, 2);
            $t->string('method', 20)->default('cash');
            $t->string('reference', 60)->nullable(); // receipt / control number
            $t->foreignId('station_id')->nullable()->constrained()->nullOnDelete(); // null = whole business
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->index(['tenant_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
