<?php

namespace App\Notifications;

use App\Models\Product;
use App\Models\Setting;
use App\Notifications\Channels\FilamentChannel;
use App\Notifications\Channels\SMSChannel;
use App\Notifications\Contracts\FilamentNotificationContract;
use App\Notifications\Contracts\SMSNotificationContract;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProductIsLowOnStock extends Notification implements ShouldQueue, SMSNotificationContract, FilamentNotificationContract
{
    use Queueable;

    public Product $product;

    /**
     * Create a new notification instance.
     */
    public function __construct(public int|string $productId)
    {
        $this->product = Product::findOrFail($productId);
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
                FilamentChannel::class
            ];
        }
        return [
            FilamentChannel::class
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

    /**
     * Determine if the notification should be sent.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        if ($channel === SMSChannel::class) {
            $config = Setting::getConfig('sms');
            if (isset($config['low_on_stock']) && !$config['low_on_stock']) {
                return false;
            }
        }
        return $this->product->stock != 0 && $this->product->stock <= $this->product->low_stock_count;   
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $text = $this->product->title;
        if ($this->product->sku) {
            $text .= ' (کد ' . $this->product->sku . ')';
        }
        return FilamentNotification::make()
            ->title('کمبود موجودی محصول')
            ->body(sprintf('موجودی محصول %s در انبار رو به اتمام است.', $text))
            ->warning()
            ->actions([
                Action::make('view')
                    ->label('مشاهده')
                    ->button()
                    ->url(filament()->getResourceUrl(Product::class, 'view', ['record' => $this->product->getKey()]))
            ])
            ->sendToDatabase($notifiable);
    }

    public function toSMS(object $notifiable): array
    {
        return [
            'to' => $notifiable->phone_number,
            'pattern' => '',
            'data' => [
                'title' => $this->product->title,
                'sku' => $this->product->sku ?: 'نامشخص',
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
            //
        ];
    }
}
