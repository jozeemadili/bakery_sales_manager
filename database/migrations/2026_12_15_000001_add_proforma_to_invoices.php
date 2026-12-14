<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Invoices can start as a proforma (no stock taken) and are confirmed once the customer agrees. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $t) {
            $t->timestamp('confirmed_at')->nullable();
            $t->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
        });
        Schema::table('day_closings', function (Blueprint $t) {
            $t->json('invoice_summary')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $t) {
            $t->dropConstrainedForeignId('confirmed_by');
            $t->dropColumn('confirmed_at');
        });
        Schema::table('day_closings', fn (Blueprint $t) => $t->dropColumn('invoice_summary'));
    }
};
