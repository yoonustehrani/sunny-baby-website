<?php

namespace App\Livewire\Forms;

use App\Enums\CheckoutType;
use App\Facades\Cart;
use App\Facades\Shipping;
use App\Models\Address;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Shipping\Carrier;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Attributes\Validate;
use Livewire\Form;

class CheckoutForm extends Form
{
    #[Session]
    public string $fullname = '';

    #[Session]
    public string $phone = '';

    #[Session]
    public string $address = '';

    #[Session]
    public string $zip = '';

    #[Session]
    public string $note = '';

    #[Session]
    public ?int $provinceId = null;

    #[Session]
    public ?int $cityId = null;

    #[Session]
    public ?string $carrier_class = null;

    #[Session]
    public ?string $payment_gateway = null;

    #[Session]
    public ?Collection $discounts;

    #[Session]
    public bool $finalize = false;

    #[Session]
    public CheckoutType $checkout_type = CheckoutType::DEFAULT;

    #[Session]
    public ?int $mutable_order_id = null;

    protected function rules()
    {
        $basic = [
            'checkout_type' => ['required', Rule::enum(CheckoutType::class)],
            'mutable_order_id' => [Rule::requiredIf(fn() => $this->checkout_type == CheckoutType::ADD_TO_PREVIOUS_ORDER)],
            'payment_gateway' => 'required'
        ];
        if (! $this->isAddressRequired()) {
            return $basic;
        }
        return array_merge(
            $basic,
            [
                'fullname' => 'required|string|min:3',
                'phone' => 'numeric|regex:/09[0-9]{9}/',
                'address' => 'required|string|min:6',
                'zip' => 'numeric|digits:10',
                'note' => 'string|min:3',
                'provinceId' => 'required|exists:provinces,id',
                'cityId' => 'required|exists:cities,id',
                'carrier_class' => [Rule::requiredIf(function () {
                    switch ($this->checkout_type) {
                        case CheckoutType::ADD_TO_PREVIOUS_ORDER:
                            return $this->finalize;
                            break;
                        case CheckoutType::MUTABLE_ORDER:
                            return false;
                            break;
                        default:
                            return true;
                            break;
                    }
                })],
            ]
        );
    }

    public function getAddressForShipment(): ?Address
    {
        if (! is_null($this->mutable_order_id)) {
            return Shipment::whereOrderId($this->mutable_order_id)->first()->address;
        }
        if ($this->provinceId && $this->cityId) {
            return new Address([
                'city_id' => $this->cityId
            ]);
        }
        return null;
    }

    public function getAddress(): ?Address
    {
        $address = $this->getAddressForShipment();
        if (!$address || ! $this->phone || !$this->fullname || !$this->address) {
            return null;
        }
        return $address->fill([
            'zip'=> $this->zip ?: '1111111111',
            'phone_number'=> $this->phone,
            'fullname'=> $this->fullname,
            'text' => $this->address
        ]);
    }

    public function isAddressRequired()
    {
        switch ($this->checkout_type) {
            case CheckoutType::ADD_TO_PREVIOUS_ORDER:
                return false;
            default:
                return true;
                break;
        }
    }

    public function getOrderTotalWeight(): int
    {
        $weight = Cart::getTotalWeight();
        if ($this->mutable_order_id && $this->finalize && $this->checkout_type == CheckoutType::ADD_TO_PREVIOUS_ORDER) {
            $previous_order = Order::find($this->mutable_order_id);
            $weight += $previous_order->total_weight;
        }
        return $weight;
    }

    public function freeShipping()
    {
        return $this->discounts?->first(fn(Discount $discount) => $discount->hasFreeShipping()) ? true : false;
    }

    public function getCarrier(string $class): Carrier
    {
        return get_carrier($class, $this->getAddressForShipment(), $this->getOrderTotalWeight())
            ->setFreeShipping($this->freeShipping());
    }

    public function getCurrentCarrier(): ?Carrier
    {
        if ($this->carrier_class) {
            return $this->getCarrier($this->carrier_class);
        }
        return null;
    }

    public function getActiveCarriers(): ?Collection
    {
        if ($this->getAddressForShipment()
            && (
                $this->checkout_type == \App\Enums\CheckoutType::DEFAULT  
                || ($this->checkout_type == \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER && $this->finalize)
            )
        ) {
            return collect(Shipping::carriers())
                ->map(fn($x) => $this->getCarrier($x))
                ->filter(fn($x) => $x->isActive())
                ->keyBy(fn($x) => $x::class);
        }
        return null;
    }
}
