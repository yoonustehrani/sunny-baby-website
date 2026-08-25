<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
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
            if (!is_null($order->mutable_until) && $order->items()->paid()->count() > 0) {
                OrderService::retractMutableOrder($order);
            } else {
                $order->update([
                    'status' => OrderStatus::CANCELLED
                ]);
            }
        }
    }
}
