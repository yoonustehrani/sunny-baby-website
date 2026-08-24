<?php

namespace App\Listeners;

use App\Enums\UserRoleType;
use App\Events\ProductOutOfStock;
use App\Models\User;
use App\Notifications\ProductIsOutOfStock;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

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
        $admins = User::whereRoleType(UserRoleType::ADMIN)->get();
        foreach ($admins as $admin) {
            $admin->notify(
                new ProductIsOutOfStock($event->product->getKey())
            );
        }
    }
}
