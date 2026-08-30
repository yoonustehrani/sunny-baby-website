<?php

namespace App\Notifications\Contracts;

use Filament\Notifications\Notification;

interface FilamentNotificationContract
{
    public function toFilament(object $notifiable): Notification;
}