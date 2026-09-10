<?php

namespace App\Livewire\UserAccount;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.user-account')]
class ShowOrder extends Component
{
    public ?Order $order = null;

    public function mount(int $orderId)
    {
        $user = Auth::user();
        $order = $user->orders()->findOrFail($orderId);
        $order->load('items.product.parent', 'shipment.address');
        // 'transactions', 
        $this->order = $order;
    }

    public function render()
    {
        // dd($this->order->toArray());
        return view('livewire.user-account.show-order')->title('سفارش #' . $this->order->tracking_code);
    }
}
