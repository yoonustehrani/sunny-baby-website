<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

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
            $order->update([
                'status' => OrderStatus::CANCELLED
            ]);
        }
    }
}
