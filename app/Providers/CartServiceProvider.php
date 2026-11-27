<?php

namespace App\Providers;

use App\Services\Cart\CartService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class CartServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CartService::class, function (Application $app): CartService {
            $isAffiliate = (bool) ($app->get('auth')->user()?->is_affiliate ?? false);

            return CartService::forContext($isAffiliate);
        });
    }

    public function boot(): void    
    {
        //
    }
}