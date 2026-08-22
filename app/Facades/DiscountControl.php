<?php

namespace App\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array calculateDiscounts(int $items_total, int $shipping_total, \Illuminate\Support\Collection &$discounts)
 * @method static void validateDiscountsvalidateDiscounts(\Illuminate\Support\Collection $discounts, \App\Services\CartService $cartService, ?\App\Services\Payment\PaymentGateway $paymentGateway = null, ?int $cityId = null, ?int $provinceId = null, \App\Services\Shipping\Carrier $carrier = null)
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

