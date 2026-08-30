<?php

namespace App\Services;

use App\Services\Payment\PaymentGateway;

class PaymentService
{
    // protected PaymentGateway $gateway;
    /**
     * Create a new class instance.
     */
    public function __construct(
        protected array $gateways = []
    )
    {
        
    }

    public function getGateways()
    {
        return $this->gateways;
    }

    public function getGateway(string $gatewayClass): PaymentGateway
    {
        return app($gatewayClass);
    }
}
