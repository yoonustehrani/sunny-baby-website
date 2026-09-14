<?php

namespace App\Facades;

use Illuminate\Support\Facades\Facade;
use App\SweetAlert;

/**
 * @method static SweetAlert success(string $text)
 * @method static SweetAlert error(string $text)
 * @method static SweetAlert info(string $text)
 * @method static SweetAlert warning(string $text)
 * @method static SweetAlert question(string $text)
 */
class Swal extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'sweetalert';
    }
}

