<?php

use App\Enums\ShipmentPayType;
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
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['is_free']);
            $table->integer('pay_type')->after('tracking_number')->default(ShipmentPayType::FREIGHT_FORWARD->value);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn(['pay_type']);
            $table->boolean('is_free')->default(false);
        });
    }
};
