<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pos_menus', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category')->default('Kopi');
            $table->decimal('price', 12, 2);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('pos_menu_ingredients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pos_menu_id')->constrained('pos_menus')->cascadeOnDelete();
            $table->string('item_name');
            $table->string('unit')->default('pcs');
            $table->decimal('quantity', 12, 2);
            $table->timestamps();
        });

        Schema::create('pos_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->foreignId('location_id')->constrained('locations')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('stock_transaction_id')->nullable()->constrained('stock_transactions')->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('payment_method')->default('cash'); // cash, qris, debit
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->decimal('discount', 14, 2)->default(0);
            $table->decimal('total_amount', 14, 2)->default(0);
            $table->decimal('cash_received', 14, 2)->default(0);
            $table->decimal('change_amount', 14, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('ordered_at');
            $table->timestamps();
        });

        Schema::create('pos_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pos_order_id')->constrained('pos_orders')->cascadeOnDelete();
            $table->foreignId('pos_menu_id')->nullable()->constrained('pos_menus')->nullOnDelete();
            $table->string('menu_name');
            $table->integer('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 14, 2);
            $table->string('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_order_items');
        Schema::dropIfExists('pos_orders');
        Schema::dropIfExists('pos_menu_ingredients');
        Schema::dropIfExists('pos_menus');
    }
};
