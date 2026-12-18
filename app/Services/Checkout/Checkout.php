<?php

namespace App\Services\Checkout;

use App\Enums\CheckoutType;
use App\Enums\DiscountBasis;
use App\Enums\DiscountMethod;
use App\Enums\DiscountTargetType;
use App\Facades\DiscountControl;
use App\Models\Address;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Cart\CartService;
use App\Services\Shipping\Carrier;
use Exception;
use Illuminate\Support\Collection;

class Checkout
{
    public CartService $cart;
    public CheckoutType $type;
    public User $user;
    public int|string|null $mutable_order_id = null;
    public ?bool $finalize = false;
    public ?string $carrier_class = null;
    public ?Address $address;
    public ?Shipment $shipment;
    public bool $freeShipping;
    public ?Collection $discounts;
    public ?Order $mutableOrder = null;

    private function __construct()
    {
        
    }

    public static function getInstance()
    {
        return new static();
    }

    public function setCart(CartService $cart)
    {
        $this->cart = $cart;
        return $this;
    }

    public function setType(CheckoutType $type)
    {
        $this->type = $type;
        return $this;
    }

    public function setUser(User $user)
    {
        $this->user = $user;
        return $this;
    }

    public function setMutableOrderId(int|string|null $orderId)
    {
        if (!is_null($orderId) && $this->type !== CheckoutType::ADD_TO_PREVIOUS_ORDER) {
            throw new Exception('Mutable OrderId may be set only if checkout type is ADD_TO_PREVIOUS_ORDER');
        }
        $this->mutable_order_id = $orderId;
        if ($orderId) {
            $this->mutableOrder = Order::findOrFail($orderId);
        }
        return $this;
    }

    public function setFinalize(bool $boolan)
    {
        if ($this->type === CheckoutType::ADD_TO_PREVIOUS_ORDER) {
            $this->finalize = $boolan;   
        }
        return $this;
    }

    public function setCarrierClass(string $className)
    {
        if (! class_exists($className)) {
            throw new Exception('Carrier class does not exist');
        }
        $this->carrier_class = $className;
        return $this;
    }

    public function setAddress(?Address $address)
    {
        $this->address = $address;
        return $this;
    }

    // public function setFreeShipping(bool $boolan)
    // {
    //     $this->freeShipping = $boolan;
    //     return $this;
    // }

    public function setDiscounts(?Collection $discounts)
    {
        $this->discounts = $discounts;
        $this->freeShipping = $this->discounts?->first(fn(Discount $discount) => $discount->hasFreeShipping()) ? true : false;
        return $this;
    }

    public function setShipment(?Shipment $shipment)
    {
        $this->shipment = $shipment;
        return $this;
    }

    public function getCarrier(string $className)
    {
        return get_carrier($className, $this->getAddressForShipment(), $this->getOrderTotalWeight());
    }

    public function getOrderTotalWeight(): int
    {
        $weight = $this->cart->getTotalWeight();
        if ($this->mutable_order_id && $this->finalize && $this->type == CheckoutType::ADD_TO_PREVIOUS_ORDER) {
            $previous_order = Order::find($this->mutable_order_id);
            $weight += $previous_order->total_weight;
        }
        return $weight;
    }

    protected function getAddressForShipment()
    {
        return $this->address;
    }

    public function getCurrentCarrier(): ?Carrier
    {
        if ($this->carrier_class) {
            return $this->getCarrier($this->carrier_class)->setFreeShipping($this->freeShipping);
        }
        return null;
    }

    public function getData(): array
    {
        $data = [
            'cart_total' => $this->cart->sums()['total'],
            'shipping_total' => 0,
            'total_discount' => 0,
            'total' => 0,
        ];

        if ($this->carrier_class && $this->getAddressForShipment()) {
            if (($this->finalize && $this->type == CheckoutType::ADD_TO_PREVIOUS_ORDER) || $this->type == CheckoutType::DEFAULT) {
                $data['shipping_total'] = $this->getCurrentCarrier()->calculate();
            }
        }
        
        $data['total'] = array_sum($data);
        
        if ($this->discounts->count() > 0) {
            $data = array_merge($data, $this->calculateDiscounts($data['shipping_total']));

            $data['total'] -= $data['order_discount'];
            $data['total'] -= $data['shipping_discount'];
            
            $data['total_discount'] += $data['shipping_discount'];
            $data['total_discount'] += $data['order_discount'];

            if ($data['total'] < 0) {
                $data['total'] = 0;
            }
        }
        return $data;
    }

    public function calculateDiscounts(int $shipping_total)
    {
        $checkoutMode = true;

        $cart = null;
        $cart_sums = [];

        $order = $this->mutableOrder;

        if ($checkoutMode) {
            $cart = $this->cart;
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

        /**
         * @var Discount $discount
         */
        foreach ($this->discounts as $discount) {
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
        }

        if ($data['order_discount'] > $items_total && !$ALLOW_SUBZERO) {
            $data['order_discount'] = $items_total;
        }
        
        if ($data['shipping_discount'] > $shipping_total) {
            $data['shipping_discount'] = $shipping_total;
        }

        return $data;
    }
}