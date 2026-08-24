<?php

namespace App\Listeners;

use App\Enums\UserRoleType;
use App\Events\OrderShipped;
use App\Notifications\YourOrderIsShipped;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendOrderShippedNotification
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
    public function handle(OrderShipped $event): void
    {
        if (in_array($event->order->user->role_type, [UserRoleType::CUSTOMER, UserRoleType::AFFILIATE])) {
            $event->order->user->notify(
                new YourOrderIsShipped($event->order->getKey(), $event->order->tracking_code)
            );
        }
    }
}
