<?php

namespace App\Traits;

use App\Exceptions\DiscountException;
use App\Facades\DiscountControl;
use App\Facades\Payment;
use App\Facades\Shipping;
use App\Facades\Swal;
use App\Models\Discount;
use App\Models\Order;
use Livewire\Attributes\Validate;

trait SupportForDiscounts
{
    #[Validate(['required', 'string', 'alpha_dash:ascii', 'min:3'])]
    public string $discount_code = '';

    public function applyDiscount(Discount $discount)
    {
        if (! $discount) {
            $this->addError('discount_code', __('Invalid code'));
            $this->alert(Swal::error(__("Invalid code")));
            return;
        }
        
        if ($this->form->discounts->count() > 0 && $this->form->discounts->firstWhere('id', $discount->getKey())) {
            $this->alert(Swal::error(__("Code already applied")));
            return;
        }

        $prevDiscounts = $this->form->mutable_order_id ? Order::findOrFail($this->form->mutable_order_id)->discounts()->get() : [];

        try {
            DiscountControl::validateDiscounts(
                discounts: $this->form->discounts->merge([$discount])->merge($prevDiscounts),
                checkout: $this->getCheckoutService()->checkout,
                paymentGateway: $this->form->payment_gateway ? Payment::getGateway($this->form->payment_gateway) : null,
                cityId: $this->form->getAddressForShipment()?->city_id,
                provinceId: $this->form->getAddressForShipment()->city->province_id ?? $this->form->provinceId,
                carrier: $this->form->carrier_class ? Shipping::carrier($this->form->carrier_class) : null
            );
        } catch(DiscountException $th) {
            $this->addError('discount_code', $th->getMessage());
            $this->alert(Swal::error($th->getMessage()));
            return;
        } catch (\Throwable $th) {
            throw $th;
        }
        
        $this->alert(Swal::success(__("Code applied")));
        $this->form->discounts = $this->form->discounts->push($discount);
        $this->discount_code = '';
    }

    public function applyDiscountCode()
    {
        $this->validateOnly('discount_code');
        $discount = Discount::whereCode($this->discount_code)->active()->unexpired()->with('rules')->first();
        if ($discount) {
            $this->applyDiscount($discount);
        } else {
            $this->addError('discount_code', 'کد تخفیف یافت نشد.');
        }
    }

    public function removeDiscount(int $id)
    {
        $this->form->discounts = $this->form->discounts->filter(fn(Discount $discount) => $discount->id !== $id);
    }

    protected function applyAutoDiscounts()
    {
        // $ids = $this->form->discounts?->pluck('id')->toArray() ?: [];
        $auto_discounts = Discount::with('rules')
            ->active()->unexpired()
            ->where('auto_apply', true)
            // ->whereNotIn('id', $ids)
            ->get();

        if ($auto_discounts->count() > 0) {
            $prevDiscounts = $this->form->mutable_order_id ? Order::findOrFail($this->form->mutable_order_id)->discounts()->get() : [];
            $applicable = DiscountControl::applicableDiscounts(
                discounts: $this->form->discounts->merge($auto_discounts)->merge($prevDiscounts)->unique('id'),
                checkout: $this->getCheckoutService()->checkout,
                paymentGateway: $this->form->payment_gateway ? Payment::getGateway($this->form->payment_gateway) : null,
                cityId: $this->form->getAddressForShipment()?->city_id,
                provinceId: $this->form->getAddressForShipment()->city->province_id ?? $this->form->provinceId,
                carrier: $this->form->carrier_class ? Shipping::carrier($this->form->carrier_class) : null
            );
            $this->form->discounts = $this->form->discounts
                ->filter(fn(Discount $discount) => !$auto_discounts->pluck('id')->contains($discount->getKey()))
                ->merge($applicable)
                ->unique('id');
        }
    }
}
