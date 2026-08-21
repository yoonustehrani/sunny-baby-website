<?php

namespace App;

use App\Enums\ComparingOperatorType;
use App\Enums\DiscountRuleType;
use App\Facades\Payment;
use App\Facades\Shipping;
use App\Models\Category;
use App\Models\City;
use App\Models\Product;
use App\Models\Province;
use App\Services\Payment\PaymentGateway;
use App\Services\Shipping\Carrier;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class DiscountManager
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        
    }

    public function getOperators(DiscountRuleType $discountRuleType)
    {
        $comparative = [
            ComparingOperatorType::LESS,
            ComparingOperatorType::LESS_OR_EQUAL,
            ComparingOperatorType::GREATER,
            ComparingOperatorType::GREATER_OR_EQUAL,
            ComparingOperatorType::EQUAL,
            ComparingOperatorType::NOT_EQUAL,
        ];
        $collection = [
            ComparingOperatorType::IN,
            ComparingOperatorType::NOT_IN,
            ComparingOperatorType::EQUAL,
            ComparingOperatorType::NOT_EQUAL
        ];
        switch ($discountRuleType) {
            case DiscountRuleType::CART_TOTAL:
            case DiscountRuleType::SUCCESSFUL_PREVIOUS_ORDERS:
                return $comparative;
            case DiscountRuleType::SPECIFIC_PRODUCT_IN_CART:
            case DiscountRuleType::CATEGORY_IN_CART:
            case DiscountRuleType::ORDER_ADDRESS_STATE:
            case DiscountRuleType::ORDER_ADDRESS_CITY:
            case DiscountRuleType::PAYMENT_METHOD:
            case DiscountRuleType::SHIPPING_METHOD:
                return $collection;
            default:
                return ComparingOperatorType::cases();
        }
    }

    public function getValueOptions(DiscountRuleType $discountRuleType): Builder|array|string|null
    {
        switch ($discountRuleType) {
            case DiscountRuleType::SPECIFIC_PRODUCT_IN_CART:
                return [Product::query(), ['title', 'sku']];
            case DiscountRuleType::CATEGORY_IN_CART:
                return [Category::query(), ['name']];
            case DiscountRuleType::ORDER_ADDRESS_STATE:
                return [Province::query(), ['name']];
            case DiscountRuleType::ORDER_ADDRESS_CITY:
                return [City::query(), ['name']];
            case DiscountRuleType::PAYMENT_METHOD:
                return collect(Payment::getGateways())
                    ->map(fn (string $x) => Payment::getGateway($x))
                    ->mapWithKeys(fn(PaymentGateway $x) => [$x::class => $x->getName()])
                    ->toArray();
            case DiscountRuleType::SHIPPING_METHOD:
                return collect(Shipping::carriers())
                    ->map(fn (string $x) => Shipping::carrier($x))
                    ->mapWithKeys(fn(Carrier $x) => [$x::class => $x->getName()])
                    ->toArray();
            case DiscountRuleType::CART_TOTAL:
                return 'price';
            default:
                return null;
        }
    }
}
