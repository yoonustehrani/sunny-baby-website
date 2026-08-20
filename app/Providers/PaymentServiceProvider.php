<?php

namespace App\Providers;

use App\Services\Payment\Gateways\CardPaymentGateway;
use App\Services\Payment\Gateways\ZarinpalGateway;
use App\Services\PaymentService;
use Illuminate\Support\ServiceProvider;

class PaymentServiceProvider extends ServiceProvider
{
    protected $gateways = [
        ZarinpalGateway::class,
        CardPaymentGateway::class
    ];
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(PaymentService::class, function() {
            return new PaymentService($this->gateways);
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        foreach ($this->gateways as $class) {
            $class::boot();
        }
    }
}
