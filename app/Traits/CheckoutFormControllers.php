<?php

namespace App\Traits;

use App\Enums\DiscountRuleType;
use App\Facades\Cart;
use App\Models\Discount;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;

trait CheckoutFormControllers
{
    #[Validate(['required', 'string', 'alpha_dash:ascii', 'min:3'])]
    public string $discount_code = '';

    public function applyDiscountCode()
    {
        $this->validateOnly('discount_code');
        $discount = Discount::whereCode($this->discount_code)->unexpired()->active()->with('rules')->first();
        if (! $discount) {
            $this->addError('discount_code.invalid', __('Invalid code'));
            $this->dispatch('alert', type: 'error', message: __("Invalid code"));
            return;
        }

        if ($this->form->discounts->count() > 0) {
            if ($this->form->discounts->firstWhere('id', $discount->getKey())) {
                $this->dispatch('alert', type: 'info', message: __("Code already applied"));
                return;
            }
            if ($discount->is_exclusive) {
                $this->dispatch('alert', type: 'info', message: __("Code can't be used with other discounts"));
                return;
            }
        }
        
        /**
         * @var \App\Models\DiscountRule $rule
         */
        foreach ($discount->rules as $rule) {
            $value1 = null;
            $value2 = $rule->value;
            switch ($rule->type) {
                case DiscountRuleType::CART_TOTAL:
                    $value1 = Cart::sums()['total'];
                    break;
                case DiscountRuleType::ORDER_ADDRESS_CITY:
                    $value1 = $this->form->cityId;
                    break;
                case DiscountRuleType::ORDER_ADDRESS_STATE:
                    $value1 = $this->form->provinceId;
                    break;
                case DiscountRuleType::SPECIFIC_PRODUCT_IN_CART:
                    $value1 = Cart::all()->pluck('product.id');
                    break;
                // case SUCCESSFUL_PREVIOUS_ORDERS:
                // case DiscountRuleType::PAYMENT_METHOD:
                //     break;
                case DiscountRuleType::SHIPPING_METHOD:
                    $value1 = $this->form->carrier_class;
                    break;
            }
            if (! dynamic_compare($value1, $value2, $rule->operator)) {
                return false;
            }
        }
        $this->dispatch('alert', type: 'success', message: __("Code applied"));
        $this->form->discounts = $this->form->discounts->push($discount);
        $this->discount_code = '';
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
