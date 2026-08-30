<?php

namespace App\Notifications\Channels;

use App\Notifications\Contracts\FilamentNotificationContract;
use Illuminate\Notifications\Notification;

class FilamentChannel
{
    public function send(object $notifiable, FilamentNotificationContract $notification): void
    {
        $notification->toFilament($notifiable);
    }
}