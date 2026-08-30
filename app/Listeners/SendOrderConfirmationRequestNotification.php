<?php

namespace App\Listeners;

use App\Enums\UserRoleType;
use App\Events\OrderAwaitsPaymentConfirmation;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderConfirmationRequest;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendOrderConfirmationRequestNotification implements ShouldQueue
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
    public function handle(OrderAwaitsPaymentConfirmation $event): void
    {
        $admins = User::whereRoleType(UserRoleType::ADMIN)->get();
        foreach ($admins as $admin) {
            Notification::make()
                ->title('درخواست تایید سفارش')
                ->body(sprintf('پرداخت دستی سفارش با کد پیگیری %s دریافت شد و اکنون در انتظار تایید است.', $event->order->tracking_code))
                ->info()
                ->actions([
                    Action::make('view')
                        ->label('مشاهده')
                        ->button()
                        ->url(filament()->getResourceUrl(Order::class, 'view', ['record' => $event->order->getKey()]))
                ])
                ->sendToDatabase($admin);
            // $admin->notify(new OrderConfirmationRequest($event->order->id, $event->order->tracking_code));
        }
    }
}
