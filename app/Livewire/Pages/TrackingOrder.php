<?php

namespace App\Livewire\Pages;

use App\Facades\Swal;
use App\Models\Order;
use App\Models\User;
use App\Traits\LivewireAlerts;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Title('پیگیری سفارش')]
class TrackingOrder extends Component
{
    use LivewireAlerts;

    #[Validate('required|string|numeric')]
    public $tracking_code = '';

    #[Validate('required|regex:/09[0-9]{9}/')]
    public $phone_number = '';

    public ?Order $order = null;

    public function submit()
    {
        $this->tracking_code = english_numbers($this->tracking_code);
        $this->phone_number = english_numbers($this->phone_number);
        $this->validate();

        try {
            $user = User::wherePhoneNumber($this->phone_number)->firstOrFail();
            $order = $user->orders()
                ->whereTrackingCode($this->tracking_code)
                ->with('transactions', 'items.product.parent', 'shipment.address')
                ->firstOrFail();
            $this->order = $order;
            $this->alert(Swal::success("سفارش با شناسه {$order->tracking_code} یافت شد."));
        } catch (\Throwable $th) {
            $error = 'نتیجه ای یافت نشد.';
            $this->addError('tracking_code', $error);
            $this->alert(Swal::error($error));
        }
    }

    public function render()
    {
        return view('livewire.pages.tracking-order');
    }
}
