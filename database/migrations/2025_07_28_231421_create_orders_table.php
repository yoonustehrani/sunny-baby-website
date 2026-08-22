<?php

use App\Models\User;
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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_code')->nullable()->unique();
            $table->foreignIdFor(User::class);
            $table->char('type', 1);
            $table->char('status', 2);
            $table->timestamp('mutable_until')->nullable();
            $table->bigInteger('subtotal')->unsigned();
            $table->bigInteger('shipping_total')->unsigned();
            $table->bigInteger('total_discount')->unsigned();
            $table->bigInteger('total')->unsigned();
            $table->bigInteger('total_paid')->default(0);
            $table->integer('total_weight');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
