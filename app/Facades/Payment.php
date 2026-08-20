<?php

namespace App\Facades;

use App\Services\PaymentService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array getGateways()
 * @method static \App\Services\Payment\PaymentGateway getGateway(string $gateway_class)
 */

class Payment extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return PaymentService::class;
    }
}

