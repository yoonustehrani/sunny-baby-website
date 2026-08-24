<?php

namespace App\Notifications;

use App\Models\Order;
use App\Models\Transaction;
use App\Notifications\Channels\SMSChannel;
use App\Notifications\Contracts\SMSNotificationContract;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class YourOrderIsReceived extends Notification implements ShouldQueue, SMSNotificationContract
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public int $orderId, public string $orderTrackingCode)
    {
        //
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        if ($notifiable->phone_number) {
            return [
                SMSChannel::class,
                'database'
            ];
        }
        return [
            'database'
        ];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->line('The introduction to the notification.')
            ->action('Notification Action', url('/'))
            ->line('Thank you for using our application!');
    }

    public function toSMS(object $notifiable): array
    {
        return [
            'to' => $notifiable->phone_number,
            'pattern' => 'wk1xgy6q2oz53j5',
            'data' => [
                'order_tracking_code' => $this->orderTrackingCode,
                'fullname' => $notifiable->name ?: 'مشتری'
            ]
        ];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => 'سفارش دریافت شد',
            'body' => sprintf('سفارش شما با کد پیگیری %s دریافت شد و در حال پردازش است.', $this->orderTrackingCode),
            'buttons' => [
                'مشاهده' => route('user-account.orders.show', ['orderId' => $this->orderId])
            ]
        ];
    }
}
