<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Main shop filtering
            $table->index(
                ['type', 'is_active', 'deleted_at'],
                'products_shop_filter_idx'
            );

            // Variant lookup and EXISTS subquery
            $table->index(
                ['parent_id', 'type', 'deleted_at'],
                'products_variant_lookup_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_shop_filter_idx');
            $table->dropIndex('products_variant_lookup_idx');
        });
    }
};
