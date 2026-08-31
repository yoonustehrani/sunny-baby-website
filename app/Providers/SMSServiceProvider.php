<?php

namespace App\Providers;

use App\Facades\SMS;
use Illuminate\Support\ServiceProvider;

class SMSServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton('sms-service', function() {
            $class = "\App\Services\SMS\Providers\\" . config('services.sms.provider');
            return new $class();
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
