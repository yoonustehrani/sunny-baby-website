<?php

namespace App\Listeners;

use App\Enums\UserRoleType;
use App\Events\OrderPacked;
use App\Notifications\YourOrderIsPacked;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendOrderPackedNotification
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
    public function handle(OrderPacked $event): void
    {
        if (in_array($event->order->user->role_type, [UserRoleType::CUSTOMER, UserRoleType::AFFILIATE])) {
            $event->order->user->notify(
                new YourOrderIsPacked($event->order->getKey(), $event->order->tracking_code)
            );
        }
    }
}
