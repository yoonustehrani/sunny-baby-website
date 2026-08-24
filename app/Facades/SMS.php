<?php

namespace App\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static mixed sendPattern(string $to, string $pattern, array $data)
 * @method static mixed sendOTP(string $to, string $code)
 */
class SMS extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'sms-service';
    }
}

