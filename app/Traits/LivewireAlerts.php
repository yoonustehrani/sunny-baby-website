<?php

namespace App\Traits;

trait LivewireAlerts
{
    public function alert(string $message, string $type = 'success')
    {
        $this->dispatch('alert', type: $type, message: $message);
    }
}
