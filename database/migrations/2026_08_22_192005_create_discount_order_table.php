<?php

use App\Models\Discount;
use App\Models\Order;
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
        Schema::create('discount_order', function (Blueprint $table) {
            $table->foreignIdFor(Order::class);
            $table->foreignIdFor(Discount::class);
            $table->foreignIdFor(User::class);
            $table->timestamp('created_at')->useCurrent();
            $table->bigInteger('total')->default(0);
            $table->primary(['order_id', 'discount_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('discount_order');
    }
};
