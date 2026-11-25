<?php

namespace App\Exceptions;

use App\SweetAlert;
use Exception;
use Throwable;
use Override;

class SwalException extends Exception
{
    #[Override]
    public function __construct(protected SweetAlert $sweetAlert)
    {
        
    }

    public function getSweetAlert()
    {
        return $this->sweetAlert;
    }
}
