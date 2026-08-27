<?php

namespace App\Listeners;

use App\Events\ProductOutOfStock;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ProductIsOutOfStock;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Notification;

class SendProductOutOfStockNotification implements ShouldQueue
{
    use InteractsWithQueue;
    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(ProductOutOfStock $event): void
    {
        $smsConfig = Setting::getConfig('sms');

        if (isset($smsConfig['managers'])) {
            Notification::send(
                User::whereIn('id', $smsConfig['managers'])->get(),
                new ProductIsOutOfStock($event->product->getKey())
            );
        }
    }
}
