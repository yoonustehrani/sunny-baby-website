<?php

namespace App\Observers;

use App\Enums\OrderStatus;
use App\Events\OrderAwaitsPaymentConfirmation;
use App\Events\OrderPacked;
use App\Events\OrderReceived;
use App\Events\OrderShipped;
use App\Models\Order;
use App\Models\Product;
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
                case OrderStatus::SUSPENDED:
                    if ($order->getOriginal('status') === OrderStatus::AWAITING_PAYMENT_CONFIRMATION) {
                        OrderReceived::dispatch($order);
                    }
                    break;
                case OrderStatus::SHIPPED:
                    OrderShipped::dispatch($order);
                    break;
            }
            if ($order->status === OrderStatus::CANCELLED && $order->getOriginal('status') !== OrderStatus::CANCELLED) {
                DB::transaction(function() use($order) {
                    $items = $order->items()->unpaid()->get();
                    $products = Product::whereIn('id', $items->map(fn($x) => $x->product_id))->lockForUpdate()->get();
                    activity_log_causer_block($order, function() use($products, $items) {
                        foreach ($items as $item) {
                            $product = $products->firstWhere('id', $item->product_id);
                            $product->decrement('reserved', $item->quantity);
                        }
                    });
                }, 3);
            }
            if (in_array($order->status, [OrderStatus::PROCESSING, OrderStatus::SUSPENDED]) && in_array($order->getOriginal('status'), [OrderStatus::PENDING, OrderStatus::AWAITING_PAYMENT_CONFIRMATION])) {
                DB::transaction(function() use($order) {
                    $items = $order->items()->unpaid()->get();
                    $products = Product::whereIn('id', $items->map(fn($x) => $x->product_id))->lockForUpdate()->get();
                    activity_log_causer_block($order, function() use($products, $items) {
                        foreach ($items as $item) {
                            $product = $products->firstWhere('id', $item->product_id);
                            $product->decrement('reserved', $item->quantity);
                            $product->decrement('stock', $item->quantity);
                            $item->update([
                                'is_paid_for' => true
                            ]);
                        }
                    });
                }, 3);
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
