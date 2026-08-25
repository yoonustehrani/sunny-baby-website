<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Shipping\PishtazCarrier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Collection;

class FinalizeSuspendedOrdersThatAreDue implements ShouldQueue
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
        /**
         * @var Collection<Order> $suspendedOrdersThatAreDue
         */
        $suspendedOrdersThatAreDue = Order::whereStatus(OrderStatus::SUSPENDED)->where('mutable_until', '<=', now())->get();

        foreach ($suspendedOrdersThatAreDue as $order) {
            DB::transaction(function() use($order) {
                $order->update([
                    'status' => OrderStatus::PROCESSING,
                ]);
                $shipment = $order->shipment()->first();
                $shipment->update([
                    'carrier_class' => PishtazCarrier::class,
                    'cost' => null,
                    'discount' => null
                ]);
            });
        }
    }
}
