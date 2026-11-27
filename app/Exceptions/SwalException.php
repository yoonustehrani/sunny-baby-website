<?php

namespace App\Exceptions;

use App\SweetAlert;
use Exception;

class SwalException extends Exception
{
    public function __construct(protected SweetAlert $sweetAlert)
    {
        
    }

    public function getSweetAlert()
    {
        return $this->sweetAlert;
    }
}
