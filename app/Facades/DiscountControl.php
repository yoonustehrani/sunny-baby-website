<?php

namespace App\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array calculateDiscounts(\Illuminate\Support\Collection &$discounts, int $shipping_total, ?\App\Models\Order $order, bool $checkoutMode = true)
 * @method static void validateDiscounts(\Illuminate\Support\Collection $discounts, \App\Services\Cart\CartService $cartService, ?\App\Services\Payment\PaymentGateway $paymentGateway = null, ?int $cityId = null, ?int $provinceId = null, \App\Services\Shipping\Carrier $carrier = null)
 * @method static \Illuminate\Support\Collection|\Illuminate\Database\Eloquent\Collection applicableDiscounts(\Illuminate\Support\Collection $discounts, \App\Services\Cart\CartService $cartService, ?\App\Services\Payment\PaymentGateway $paymentGateway = null, ?int $cityId = null, ?int $provinceId = null, \App\Services\Shipping\Carrier $carrier = null)
 */
class DiscountControl extends Facade
{
    /**
     * Get the registered name of the component.
     *
     * @return string
     */
    protected static function getFacadeAccessor()
    {
        return 'discount-control';
    }
}

