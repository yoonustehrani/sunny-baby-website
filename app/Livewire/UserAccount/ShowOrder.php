<?php

namespace App\Livewire\UserAccount;

use App\Enums\OrderStatus;
use App\Facades\Swal;
use App\Models\Order;
use App\Services\OrderService;
use App\Traits\LivewireAlerts;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.user-account')]
class ShowOrder extends Component
{
    use LivewireAlerts;

    public ?Order $order = null;

    public function mount(int $orderId)
    {
        $user = Auth::user();
        $order = $user->orders()->findOrFail($orderId);
        $order->load('items.product.parent', 'shipment.address');
        // 'transactions', 
        $this->order = $order;
    }

    public function cancel()
    {
        try {
            $order = $this->order;
            if ($order->status !== OrderStatus::PENDING) return;
            $method = is_null($order->mutable_until) ? 'cancelOrder' : 'retractMutableOrder';
            OrderService::{$method}($order);

            $alert = $method == 'cancelOrder'
                ? sprintf('سفارش شماره %s با موفقیت لغو شد.', $order->tracking_code)
                : sprintf('محصولات تسویه نشده در سفارش شماره %s با موفقیت از سفارش حذف شدند.', $order->tracking_code);

            $this->alert(Swal::success($alert));
        } catch (\Throwable $th) {
            $this->alert(Swal::error('خطایی رخ داد'));
        }
    }

    public function render()
    {
        // dd($this->order->toArray());
        return view('livewire.user-account.show-order')->title('سفارش #' . $this->order->tracking_code);
    }
}
