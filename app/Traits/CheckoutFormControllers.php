<?php

namespace App\Traits;

use App\Exceptions\DiscountException;
use App\Facades\DiscountControl;
use App\Facades\Payment;
use App\Facades\Shipping;
use App\Models\Discount;
use App\Models\Order;
use App\Services\CartService;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;

trait CheckoutFormControllers
{
    #[Validate(['required', 'string', 'alpha_dash:ascii', 'min:3'])]
    public string $discount_code = '';

    public function applyDiscount(Discount $discount)
    {
        if (! $discount) {
            $this->addError('discount_code', __('Invalid code'));
            $this->dispatch('alert', type: 'error', message: __("Invalid code"));
            return;
        }
        
        if ($this->form->discounts->count() > 0 && $this->form->discounts->firstWhere('id', $discount->getKey())) {
            $this->dispatch('alert', type: 'error', message: __("Code already applied"));
            return;
        }

        $prevDiscounts = $this->form->mutable_order_id ? Order::findOrFail($this->form->mutable_order_id)->discounts()->get() : [];

        try {
            DiscountControl::validateDiscounts(
                discounts: $this->form->discounts->merge([$discount])->merge($prevDiscounts),
                cartService: CartService::getInstance(),
                paymentGateway: $this->form->payment_gateway ? Payment::getGateway($this->form->payment_gateway) : null,
                cityId: $this->form->getAddressForShipment()?->city_id,
                provinceId: $this->form->getAddressForShipment()->city->province_id ?? $this->form->provinceId,
                carrier: $this->form->carrier_class ? Shipping::carrier($this->form->carrier_class) : null
            );
        } catch(DiscountException $th) {
            $this->addError('discount_code', $th->getMessage());
            $this->dispatch('alert', type: 'error', message: $th->getMessage());
            return;
        } catch (\Throwable $th) {
            throw $th;
        }
        
        $this->dispatch('alert', type: 'success', message: __("Code applied"));
        $this->form->discounts = $this->form->discounts->push($discount);
        $this->discount_code = '';
    }

    public function applyDiscountCode()
    {
        $this->validateOnly('discount_code');
        $discount = Discount::whereCode($this->discount_code)->active()->unexpired()->with('rules')->first();
        $this->applyDiscount($discount);
    }

    public function removeDiscount(int $id)
    {
        $this->form->discounts = $this->form->discounts->filter(fn(Discount $discount) => $discount->id !== $id);
    }

    #[On('select.option.province')]
    public function provinceSelected(int $id)
    {
        $this->form->provinceId = $id;
    }

    #[On('unselect.option.province')]
    public function provinceUnselected()
    {
        $this->form->provinceId = null;
        $this->cityUnselected();
    }

    #[On('select.option.city')]
    public function citySelected(int $id)
    {
        $this->form->cityId = $id;
        $this->setCarrierClass(null);
    }

    #[On('unselect.option.city')]
    public function cityUnselected()
    {
        $this->form->cityId = null;
        $this->setCarrierClass(null);
    }

    public function setCarrierClass(?string $class = null)
    {
        $this->form->carrier_class = $class;
    }

    public function setMutableOrderId(int $orderId)
    {
        $this->form->mutable_order_id = $orderId;
    }
}
