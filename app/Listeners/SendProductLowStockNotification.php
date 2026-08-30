<?php

namespace App\Listeners;

use App\Events\ProductLowStock;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\ProductIsLowOnStock;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Notification;

class SendProductLowStockNotification implements ShouldQueue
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
    public function handle(ProductLowStock $event): void
    {
        $smsConfig = Setting::getConfig('sms');

        if (isset($smsConfig['managers'])) {
            Notification::send(
                User::whereIn('id', $smsConfig['managers'])->get(),
                new ProductIsLowOnStock($event->product->getKey())
            );
        }
    }
}
