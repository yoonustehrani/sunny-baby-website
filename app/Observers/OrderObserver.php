<?php

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Events\OrderAwaitsPaymentConfirmation;
use App\Events\OrderPacked;
use App\Events\OrderReceived;
use App\Events\OrderShipped;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use Illuminate\Support\Facades\DB;

class OrderObserver
{
    /**
     * Handle the Order "creating" event.
     */
    public function creating(Order $order): void
    {
        if (! $order->status) {
            $order->status = OrderStatus::PENDING;
        }
    }

    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        //
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        if ($order->wasChanged('status')) {
            switch ($order->status) {
                case OrderStatus::PACKAGED:
                    OrderPacked::dispatch($order);
                    break;
                case OrderStatus::AWAITING_PAYMENT_CONFIRMATION:
                    OrderAwaitsPaymentConfirmation::dispatch($order);
                    break;
                case OrderStatus::PROCESSING:
                    OrderReceived::dispatch($order);
                    break;
                // case OrderStatus::SUSPENDED:
                //     if ($order->getOriginal('status') === OrderStatus::AWAITING_PAYMENT_CONFIRMATION) {
                //         OrderReceived::dispatch($order);
                //     }
                //     break;
                case OrderStatus::SHIPPED:
                    OrderShipped::dispatch($order);
                    break;
            }
            if ($order->status === OrderStatus::CANCELLED && $order->getOriginal('status') !== OrderStatus::CANCELLED) {
                OrderService::cancelOrder($order);
            }

            if (in_array($order->status, [OrderStatus::PROCESSING, OrderStatus::SUSPENDED]) && in_array($order->getOriginal('status'), [OrderStatus::PENDING, OrderStatus::AWAITING_PAYMENT_CONFIRMATION])) {
                OrderService::approveOrder($order);
            }
        }
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void
    {
        
    }

    /**
     * Handle the Order "restored" event.
     */
    public function restored(Order $order): void
    {
        //
    }

    /**
     * Handle the Order "force deleted" event.
     */
    public function forceDeleted(Order $order): void
    {
        $order->transactions()->forceDelete();
    }
}
