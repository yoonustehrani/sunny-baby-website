<?php

namespace App\Notifications\Contracts;

interface SMSNotificationContract
{
    public function toSMS(object $notifiable): array;
}