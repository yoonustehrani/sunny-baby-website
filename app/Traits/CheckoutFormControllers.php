<?php

namespace App\Traits;

use App\Exceptions\DiscountException;
use App\Facades\DiscountControl;
use App\Facades\Payment;
use App\Facades\Shipping;
use App\Facades\Swal;
use App\Models\Discount;
use App\Models\Order;
use App\Services\Cart\CartService;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;

trait CheckoutFormControllers
{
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
