<?php

use App\Models\FeatureVariable;
use App\Models\ProductFeature;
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
        Schema::create('product_feature_variables', function (Blueprint $table) {
            $table->foreignIdFor(ProductFeature::class)->constrained()->cascadeOnDelete();
            $table->foreignIdFor(FeatureVariable::class)->constrained()->cascadeOnDelete();
            $table->primary(['product_feature_id', 'feature_variable_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_feature_variables');
    }
};
