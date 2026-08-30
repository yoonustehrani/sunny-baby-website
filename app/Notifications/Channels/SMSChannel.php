<?php

namespace App\Notifications\Channels;

use App\Facades\SMS;
use App\Notifications\Contracts\SMSNotificationContract;
use Illuminate\Notifications\Notification;

class SMSChannel
{
    public function send(object $notifiable, SMSNotificationContract $notification): void
    {
        $params = $notification->toSMS($notifiable);

        SMS::sendPattern(...$params);
    }
}