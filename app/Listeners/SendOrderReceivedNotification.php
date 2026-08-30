<?php

namespace App\Listeners;

use App\Enums\UserRoleType;
use App\Events\OrderReceived;
use App\Notifications\YourOrderIsReceived;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendOrderReceivedNotification
{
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
    public function handle(OrderReceived $event): void
    {
        if (in_array($event->order->user->role_type, [UserRoleType::CUSTOMER, UserRoleType::AFFILIATE])) {
            $event->order->user->notify(
                new YourOrderIsReceived($event->order->getKey(), $event->order->tracking_code)
            );
        }
    }
}
