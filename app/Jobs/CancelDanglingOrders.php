<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class CancelDanglingOrders implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $danglingOrders = Order::whereStatus(OrderStatus::PENDING)->where('updated_at', '<', now()->subHour())->get();
        foreach ($danglingOrders as $order) {
            if (!is_null($order->mutable_until)) {
                DB::transaction(function() use($order) {
                    $order->update([
                        'status' => OrderStatus::SUSPENDED
                    ]);
                    $items = $order->items()->unpaid()->get();
                    $products = Product::whereIn('id', $items->map(fn($x) => $x->product_id))->lockForUpdate()->get();
                    activity_log_causer_block($order, function() use($products, $items) {
                        foreach ($items as $item) {
                            $product = $products->firstWhere('id', $item->product_id);
                            $product->decrement('reserved', $item->quantity);
                        }
                    });
                });
            } else {
                $order->update([
                    'status' => OrderStatus::CANCELLED
                ]);
            }
        }
    }
}
