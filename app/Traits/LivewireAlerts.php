<?php

namespace App\Traits;

use App\SweetAlert;

trait LivewireAlerts
{
    public function alert(SweetAlert $swal)
    {
        $this->dispatch('alert', ...$swal->getParams());
    }
}
