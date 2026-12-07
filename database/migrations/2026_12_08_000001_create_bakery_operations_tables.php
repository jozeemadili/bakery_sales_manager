<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------- SaaS plans ----------
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->unsignedInteger('max_stations')->nullable(); // null = unlimited
            $t->unsignedInteger('max_users')->nullable();
            $t->decimal('monthly_price', 12, 2)->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::table('tenants', function (Blueprint $t) {
            $t->foreignId('plan_id')->nullable()->after('status')->constrained()->nullOnDelete();
            $t->string('domain')->nullable()->unique()->after('slug'); // e.g. irisbakery.co.tz
            $t->string('currency', 8)->default('TSh')->after('domain');
            $t->unsignedTinyInteger('attendant_max_discount')->default(10)->after('currency'); // percent
            $t->string('receipt_footer')->nullable()->after('attendant_max_discount');
            $t->string('default_locale', 5)->default('en')->after('receipt_footer');
        });

        Schema::table('users', function (Blueprint $t) {
            $t->string('locale', 5)->nullable()->after('is_active');
        });

        // ---------- Master data ----------
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('address')->nullable();
            $t->timestamps();
        });

        Schema::create('materials', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('base_unit', 20); // kg, L, pcs, g
            $t->decimal('stock_qty', 14, 3)->default(0);
            $t->decimal('avg_cost', 14, 4)->default(0); // per base unit
            $t->decimal('reorder_level', 14, 3)->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('material_units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('material_id')->constrained()->cascadeOnDelete();
            $t->string('name', 40);              // Bag, Jerrycan, Tray
            $t->decimal('factor', 14, 3);        // base units per this unit (Bag = 50 kg)
            $t->timestamps();
        });

        Schema::create('product_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->timestamps();
        });

        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('product_categories')->nullOnDelete();
            $t->string('name');
            $t->string('unit', 20)->default('pcs');
            $t->decimal('default_price', 12, 2)->default(0);
            $t->string('image_path')->nullable();
            $t->text('description')->nullable();
            $t->decimal('kitchen_stock', 14, 3)->default(0);
            $t->decimal('avg_cost', 14, 4)->default(0); // production cost per unit
            $t->boolean('is_active')->default(true);
            $t->boolean('show_on_website')->default(true);
            $t->timestamps();
        });

        Schema::create('recipes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
            $t->decimal('yield_qty', 14, 3); // pieces one batch of this recipe gives
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('recipe_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $t->foreignId('material_id')->constrained()->cascadeOnDelete();
            $t->decimal('qty', 14, 3); // base units
            $t->timestamps();
        });

        // ---------- Production ----------
        Schema::create('material_receipts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('reference');
            $t->date('date');
            $t->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $t->string('supplier_ref')->nullable();
            $t->decimal('total', 14, 2)->default(0);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('material_receipt_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('material_receipt_id')->constrained()->cascadeOnDelete();
            $t->foreignId('material_id')->constrained();
            $t->string('unit_name', 40);
            $t->decimal('factor', 14, 3);
            $t->decimal('qty', 14, 3);
            $t->decimal('unit_price', 14, 2);
            $t->decimal('base_qty', 14, 3);
            $t->decimal('line_total', 14, 2);
            $t->timestamps();
        });

        Schema::create('production_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('reference');
            $t->date('date');
            $t->decimal('total_cost', 14, 2)->default(0);
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('batch_inputs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('material_id')->constrained();
            $t->decimal('qty', 14, 3);
            $t->decimal('expected_qty', 14, 3)->nullable(); // from recipes
            $t->decimal('unit_cost', 14, 4);
            $t->decimal('line_cost', 14, 2);
            $t->timestamps();
        });

        Schema::create('batch_outputs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('production_batch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->decimal('qty', 14, 3);       // good pieces
            $t->decimal('waste_qty', 14, 3)->default(0);
            $t->decimal('unit_cost', 14, 4);
            $t->decimal('total_cost', 14, 2);
            $t->timestamps();
        });

        // Every stock change, for materials, the kitchen store and each station.
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('location');                       // material | kitchen | station
            $t->foreignId('station_id')->nullable();
            $t->string('item_type');                       // material | product
            $t->unsignedBigInteger('item_id');
            $t->string('type');                            // receipt, production, dispatch, receive, sale, invoice, return, waste, adjust
            $t->decimal('qty', 14, 3);                     // + in / - out
            $t->decimal('unit_cost', 14, 4)->default(0);
            $t->nullableMorphs('source');
            $t->foreignId('user_id')->nullable();
            $t->date('date');
            $t->string('note')->nullable();
            $t->timestamps();
            $t->index(['tenant_id', 'location', 'item_type', 'item_id']);
            $t->index(['tenant_id', 'station_id', 'date']);
        });

        // ---------- Sales stations ----------
        Schema::create('stations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('location')->nullable();
            $t->string('phone')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('station_user', function (Blueprint $t) {
            $t->foreignId('station_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['station_id', 'user_id']);
        });

        Schema::create('station_stocks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('station_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->decimal('qty', 14, 3)->default(0);
            $t->decimal('price', 12, 2)->nullable(); // station price; null = product default
            $t->decimal('unit_cost', 14, 4)->default(0);
            $t->timestamps();
            $t->unique(['station_id', 'product_id']);
        });

        Schema::create('dispatches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('reference');
            $t->foreignId('station_id')->constrained();
            $t->date('date');
            $t->string('status')->default('pending'); // pending | received | discrepancy
            $t->foreignId('dispatched_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('received_at')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('dispatch_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('dispatch_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->decimal('qty_sent', 14, 3);
            $t->decimal('qty_received', 14, 3)->nullable();
            $t->decimal('unit_cost', 14, 4)->default(0);
            $t->decimal('price', 12, 2)->nullable();
            $t->timestamps();
        });

        // ---------- Customers, sales, invoices ----------
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('tin')->nullable();
            $t->string('address')->nullable();
            $t->decimal('credit_limit', 14, 2)->default(0); // 0 = no limit
            $t->timestamps();
        });

        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('reference');
            $t->foreignId('station_id')->constrained();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->date('date');
            $t->decimal('subtotal', 14, 2);
            $t->decimal('line_discount', 14, 2)->default(0);
            $t->decimal('order_discount', 14, 2)->default(0);
            $t->decimal('total', 14, 2);
            $t->decimal('paid', 14, 2);
            $t->decimal('change', 14, 2)->default(0);
            $t->decimal('cost', 14, 2)->default(0);
            $t->timestamps();
            $t->index(['tenant_id', 'date']);
        });

        Schema::create('sale_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->decimal('qty', 14, 3);
            $t->decimal('price', 12, 2);
            $t->decimal('discount', 12, 2)->default(0); // line amount
            $t->decimal('total', 14, 2);
            $t->decimal('unit_cost', 14, 4)->default(0);
            $t->timestamps();
        });

        Schema::create('sale_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $t->string('method', 20);
            $t->decimal('amount', 14, 2);
            $t->string('reference')->nullable();
            $t->timestamps();
        });

        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->string('reference');
            $t->foreignId('station_id')->constrained();
            $t->foreignId('customer_id')->constrained();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->date('date');
            $t->date('due_date')->nullable();
            $t->decimal('subtotal', 14, 2);
            $t->decimal('discount', 14, 2)->default(0);
            $t->decimal('total', 14, 2);
            $t->decimal('paid', 14, 2)->default(0);
            $t->decimal('cost', 14, 2)->default(0);
            $t->string('status')->default('unpaid'); // unpaid | partial | paid
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->decimal('qty', 14, 3);
            $t->decimal('price', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('total', 14, 2);
            $t->decimal('unit_cost', 14, 4)->default(0);
            $t->timestamps();
        });

        Schema::create('invoice_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $t->date('date');
            $t->string('method', 20);
            $t->decimal('amount', 14, 2);
            $t->string('reference')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
        });

        // ---------- End of day ----------
        Schema::create('day_closings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('station_id')->constrained();
            $t->date('date');
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->decimal('expected_cash', 14, 2)->default(0);
            $t->decimal('counted_cash', 14, 2)->default(0);
            $t->json('payments_summary')->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['station_id', 'date']);
        });

        Schema::create('day_closing_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('day_closing_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->constrained();
            $t->decimal('expected', 14, 3);
            $t->decimal('counted', 14, 3);
            $t->decimal('returned', 14, 3)->default(0);
            $t->decimal('wasted', 14, 3)->default(0);
            $t->decimal('variance', 14, 3)->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['day_closing_items', 'day_closings', 'invoice_payments', 'invoice_items', 'invoices', 'sale_payments', 'sale_items', 'sales', 'customers',
            'dispatch_items', 'dispatches', 'station_stocks', 'station_user', 'stations', 'stock_movements', 'batch_outputs', 'batch_inputs',
            'production_batches', 'material_receipt_items', 'material_receipts', 'recipe_items', 'recipes', 'products', 'product_categories',
            'material_units', 'materials', 'suppliers'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('locale'));
        Schema::table('tenants', function (Blueprint $t) {
            $t->dropConstrainedForeignId('plan_id');
            $t->dropColumn(['domain', 'currency', 'attendant_max_discount', 'receipt_footer', 'default_locale']);
        });
        Schema::dropIfExists('plans');
    }
};
