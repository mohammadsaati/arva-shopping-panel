<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variant_group_colors', function (Blueprint $table): void {
            $table->foreignId('group_id')->constrained('product_variant_groups')->cascadeOnDelete();
            $table->foreignId('color_id')->constrained()->restrictOnDelete();

            $table->primary(['group_id', 'color_id']);
            $table->index(['color_id', 'group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variant_group_colors');
    }
};
