<?php

namespace App\Listeners;

use App\Enums\UserRoleType;
use App\Events\ProductLowStock;
use App\Models\User;
use App\Notifications\ProductIsLowOnStock;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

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
        $admins = User::whereRoleType(UserRoleType::ADMIN)->get();
        foreach ($admins as $admin) {
            $admin->notify(
                new ProductIsLowOnStock($event->product->getKey())
            );
        }
    }
}
