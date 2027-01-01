<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variant_group_sizes', function (Blueprint $table): void {
            $table->foreignId('group_id')->constrained('product_variant_groups')->cascadeOnDelete();
            $table->foreignId('size_id')->constrained()->restrictOnDelete();

            $table->primary(['group_id', 'size_id']);
            $table->index(['size_id', 'group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variant_group_sizes');
    }
};
