<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopping_cart_items', function (Blueprint $table): void {
            $table->foreignId('color_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('size_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('selection_key', 41)->default('');
            $table->unique(['shopping_cart_id', 'product_id', 'selection_key'], 'cart_items_product_selection_unique');
        });

        Schema::table('shopping_cart_items', function (Blueprint $table): void {
            $table->dropUnique(['shopping_cart_id', 'product_id']);
        });
    }

    public function down(): void
    {
        $hasMultipleSelections = DB::table('shopping_cart_items')
            ->select('shopping_cart_id', 'product_id')
            ->groupBy('shopping_cart_id', 'product_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($hasMultipleSelections) {
            throw new RuntimeException('Cannot restore one row per product while carts contain multiple selections.');
        }

        Schema::table('shopping_cart_items', function (Blueprint $table): void {
            $table->unique(['shopping_cart_id', 'product_id']);
            $table->dropUnique('cart_items_product_selection_unique');
            $table->dropConstrainedForeignId('color_id');
            $table->dropConstrainedForeignId('size_id');
            $table->dropColumn('selection_key');
        });
    }
};
