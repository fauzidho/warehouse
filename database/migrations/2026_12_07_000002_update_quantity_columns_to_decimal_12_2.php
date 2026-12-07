<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table) {
            $table->decimal('minimum_stock', 12, 2)->default(5)->change();
            $table->decimal('current_stock', 12, 2)->default(0)->change();
        });

        Schema::table('stock_transaction_items', function (Blueprint $table) {
            $table->decimal('quantity', 12, 2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('stock_transaction_items', function (Blueprint $table) {
            $table->decimal('quantity', 10, 2)->change();
        });

        Schema::table('items', function (Blueprint $table) {
            $table->decimal('minimum_stock', 10, 2)->default(5)->change();
            $table->decimal('current_stock', 10, 2)->default(0)->change();
        });
    }
};
