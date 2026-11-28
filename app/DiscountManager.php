<?php

namespace App;

use App\Enums\ComparingOperatorType;
use App\Enums\{CheckoutType, DiscountBasis, DiscountRuleType, DiscountTargetType, DiscountMethod};
use App\Exceptions\DiscountException;
use App\Facades\Payment;
use App\Facades\Shipping;
use App\Models\{Discount, Product, City, Category, Order, Province};
use App\Services\Cart\CartService;
use App\Services\Checkout\Checkout;
use App\Services\Payment\PaymentGateway;
use App\Services\Shipping\Carrier;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class DiscountManager
{
    /**
     * Create a new class instance.
     */
    public function __construct()
    {
        
    }

    public function applicableDiscounts(Collection|EloquentCollection $discounts, Checkout $checkout, ?PaymentGateway $paymentGateway = null, ?int $cityId = null, ?int $provinceId = null, ?Carrier $carrier = null)
    {
        return $discounts->filter(function (Discount $discount) use($checkout, $paymentGateway, $cityId, $provinceId, $carrier) {
            try {
                $this->validateDiscount($discount, $checkout, $paymentGateway, $cityId, $provinceId, $carrier);
                return true;
            } catch (\Throwable $th) {
                // throw $th;
                return false;
            }
        });
    }

    protected function validateDiscount(Discount $discount, Checkout $checkout, ?PaymentGateway $paymentGateway = null, ?int $cityId = null, ?int $provinceId = null, ?Carrier $carrier = null)
    {
        if ($discount->expires_at?->lt(now())) {
            throw new DiscountException($discount, 'کد تخفیف منقضی شده است.');
        }
        if ($discount->max_usage && $discount->usages()->count() >= $discount->max_usage) {
            throw new DiscountException($discount, 'تعداد مجاز استفاده از این کد به پایان رسیده است.');
        }
        if ($discount->max_user_usage && $discount->usages()->where('discount_order.user_id', Auth::id())->count() >= $discount->max_user_usage) {
            throw new DiscountException($discount, "هر کاربر فقط {$discount->max_user_usage} بار می تواند از این کد استفاده کند.");
        }

        if ($discount->target === DiscountTargetType::SHIPPING && !$carrier) {
            throw new DiscountException($discount, 'شیوه ارسال محصول تعیین نشده است.');
        }

        if ($discount->exclude_discounted_items && cart()->all()->filter(fn($item) => $item->discountTotal() == 0)->count() < 1) {
            throw new DiscountException($discount, 'این کد فقط روی محصولات بدون تخفیف فعال می‌شود');
        }

        if ($discount->basis === DiscountBasis::ORDER && $checkout->type != CheckoutType::DEFAULT) {
            if (
                $checkout->type == CheckoutType::MUTABLE_ORDER
                ||
                (!is_null($checkout->mutable_order_id) && !$checkout->finalize) // add-to-order but not finalized
            ) {
                throw new DiscountException($discount, 'فقط در صورتی که سفارش نهایی شود می‌توانید استفاده کنید.');
            }
        }

        foreach ($discount->rules as $rule) {
            $value1 = null;
            $value2 = $rule->value;
            try {
                switch ($rule->type) {
                    case DiscountRuleType::CART_TOTAL:
                        $value1 = $checkout->cart->sums()['total'];
                        if ($discount->basis === DiscountBasis::ORDER && $checkout->mutable_order_id) {
                            $value1 += $checkout->mutableOrder->subtotal;
                        }
                        break;
                    case DiscountRuleType::ORDER_ADDRESS_CITY:
                        if (is_null($cityId)) {
                            throw new Exception('شهر تعیین نشده است.');
                        }
                        $value1 = $cityId;
                        break;
                    case DiscountRuleType::ORDER_ADDRESS_STATE:
                        if (is_null($provinceId)) {
                            throw new Exception('استان تعیین نشده است.');
                        }
                        $value1 = $provinceId;
                        break;
                    case DiscountRuleType::SPECIFIC_PRODUCT_IN_CART:
                        $value1 = $checkout->cart->all()->pluck('product.id');
                        break;
                    case DiscountRuleType::SUCCESSFUL_PREVIOUS_ORDERS:
                        if (! Auth::check()) {
                            throw new Exception('برای استفاد از این کد وارد حساب کاربری شوید.');
                        }
                        $value1 = Auth::user()->orders()->pluck('id')->toArray();
                    case DiscountRuleType::PAYMENT_METHOD:
                        if (is_null($paymentGateway)) {
                            throw new Exception('روش پرداخت انتخاب نشده است.');
                        }
                        $value1 = $paymentGateway::class;
                        break;
                    case DiscountRuleType::SHIPPING_METHOD:
                        if (is_null($carrier)) {
                            throw new Exception('روش ارسال انتخاب نشده است.');
                        }
                        $value1 = $carrier::class;
                        break;
                }
            } catch (\Throwable $th) {
                throw new DiscountException($discount, $th->getMessage());
            }
            if (! dynamic_compare($value1, $value2, $rule->operator)) {
                throw new DiscountException($discount, "شرایط تخفیف رعایت نشده است.");
            }
        }
    }

    public function validateDiscounts(Collection $discounts, Checkout $checkout, ?PaymentGateway $paymentGateway = null, ?int $cityId = null, ?int $provinceId = null, ?Carrier $carrier = null)
    {
        foreach ($discounts as $discount) {
            if ($discount->is_exclusive && $discounts->count() > 1) {
                throw new DiscountException($discount, __("Code can't be used with other discounts"));
            }
            if ($discounts->where('id', $discount->getKey())->count() > 1) {
                throw new DiscountException($discount, __("Code already applied"));
            }
            $this->validateDiscount($discount, $checkout, $paymentGateway, $cityId, $provinceId, $carrier);
        }
    }

    /**
     * @param \Illuminate\Support\Collection<Discount> &$discounts
     * @param int $shipping_total
     * @param Order $order
     * @param bool $checkoutMode
     */
    public function calculateDiscounts(Collection &$discounts, int $shipping_total, ?Order $order = null, $checkoutMode = true)
    {
        $cart = null;
        $cart_sums = [];

        if ($checkoutMode) {
            $cart = cart();
            $cart_sums = $cart->sums();
            $items_total = $cart_sums['total'];
        } else {
            $items_total = $order?->subtotal ?: 0;
        }

        $data = [
            'order_discount' => 0,
            'shipping_discount' => 0
        ];

        $ALLOW_SUBZERO = false;

        $discounts->each(function(Discount $discount) use (&$ALLOW_SUBZERO, $cart, $cart_sums, $checkoutMode, $items_total, $order, $shipping_total, &$data) {
            $amount = 0;
            switch ($discount->target) {
                case DiscountTargetType::ORDER:
                    $key = 'order_discount';
                    $base = $items_total;
                    if ($checkoutMode) {
                        if ($discount->exclude_discounted_items && $cart_sums['total_discount'] > 0) {
                            // rebase on non-discounted items
                            $base = $cart->all()
                                ->filter(fn($x) => $x->discountTotal() <= 0)
                                ->sum(fn($x) => $x->total());
                        }
                        if ($discount->basis === DiscountBasis::ORDER && !is_null($order?->getKey())) {
                            $base += $order->subtotal;
                            $ALLOW_SUBZERO = true;
                        }
                    }
                    break;
                case DiscountTargetType::SHIPPING:
                    $key = 'shipping_discount';
                    $base = $shipping_total;
                    break;
                default:
                    throw new Exception('Unknown DiscountTargetType');
            }

            $amount = match ($discount->method) {
                DiscountMethod::FIXED_AMOUNT => $discount->value,
                DiscountMethod::PERCENTAGE => intval($base * ($discount->value / 100)),
            };

            $amount = intval($amount / 1000) * 1000;

            if (!is_null($discount->max_discount_amount) && $discount->max_discount_amount < $amount) {
                $amount = $discount->max_discount_amount;
            }

            $discount->applied_amount = $amount;

            $data[$key] += $amount;
        });

        if ($data['order_discount'] > $items_total && !$ALLOW_SUBZERO) {
            $data['order_discount'] = $items_total;
        }
        
        if ($data['shipping_discount'] > $shipping_total) {
            $data['shipping_discount'] = $shipping_total;
        }

        return compact('data', 'discounts');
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
