<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Exceptions\SwalException;
use App\Facades\{DiscountControl, Payment, Shipping, Swal};
use App\Livewire\Forms\CheckoutForm;
use App\Livewire\Pages\ShowCart;
use App\Models\{Discount, Order, User};
use App\Services\{OrderService};
use App\Services\Checkout\CheckoutService;
use App\Services\Payment\Gateways\WalletPaymentGateway;
use App\Traits\{CheckoutFormControllers, LivewireAlerts};
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class ShowCheckout extends Component
{
    use LivewireAlerts, CheckoutFormControllers;

    public CheckoutForm $form;

    protected $listeners = [
        'user-logged-in' => '$refresh',
        'user-logged-out' => '$refresh',
        'cart-updated' => '$refresh'
    ];

    public function mount()
    {
        if (cart()->count() == 0) {
            $this->redirect(ShowCart::class);
        }
        if ($this->form->note == '') {
            $this->form->note = cart()->toArray()['meta']['note'] ?? '';
        }
        if (! isset($this->form->discounts)) {
            $this->form->discounts = collect([]);
        }
        $this->applyAutoDiscounts();
    }

    public function updated(mixed $property)
    {
        switch ($property) {
            case 'form.checkout_type':
                $this->form->mutable_order_id = null;
                break;
            case 'form.mutable_order_id':
                $this->form->note = Order::find($this->form->mutable_order_id)->notes;
                break;
        }
        $this->applyAutoDiscounts();
    }

    #[On('cart-updated')]
    public function fresh()
    {
        $this->applyAutoDiscounts();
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
                discounts: $this->form->discounts->merge($auto_discounts)->merge($prevDiscounts),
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

    protected function getUserSuspendedOrders(): null|Collection
    {
        if(! Auth::check()) return null;
        /**
         * @var \App\Models\User $user
         */
        $user = Auth::user();
        return $user->orders()->mutable()->get();
    }
    
    #[On('retract-order')]
    public function retractOrder(string|int $orderId)
    {
        try {
            $order = Order::findOrFail($orderId);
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

    public function getCheckoutService()
    {
        $checkoutService = new CheckoutService();
        $checkoutService->checkout
            ->setCart(cart())
            ->setType($this->form->checkout_type)
            ->setMutableOrderId($this->form->mutable_order_id)
            ->setFinalize($this->form->finalize)
            ->setAddress($this->form->getAddress())
            ->setDiscounts($this->form->discounts);

        if ($this->form->carrier_class) {
            $checkoutService->checkout->setCarrierClass($this->form->carrier_class);
        }
        return $checkoutService;
    }

    public function submit()
    {
        $this->form->phone = english_numbers($this->form->phone);
        $this->form->zip = english_numbers($this->form->zip) ?? '';
        $this->form->validate();

        $user = Auth::user() ?: User::firstOrCreate(
            ['phone_number' => $this->form->phone],
            ['name' => $this->form->fullname]
        );

        $checkoutService = $this->getCheckoutService();
        $checkout = $checkoutService->checkout->setUser($user);

        try {
            $orderService = $checkoutService->process();
            $orderService->setOrderNotes($this->form->note);
            // Saving the order (+ items and shipment)
            $order = $orderService->save($checkout);
        } catch(SwalException $exception) {
            $this->alert($exception->getSweetAlert());
            return;
        } catch (\Throwable $th) {
            throw $th;
        }

        $gatewayName = array_last(explode('\\', $this->form->payment_gateway));

        $this->dispatch('payment-redirecting');
        try {
            // Redirecting to payment service
            return $this->redirectRoute('orders.pay', ['order' => $order, 'gateway' => $gatewayName]);
        } catch (\Throwable $th) {
            return $this->redirectRoute('user-account.orders');
        }
    }

    public function render()
    {
        if (cart()->count() == 0) {
            $this->redirect(ShowCart::class);
        }
        $checkoutService = $this->getCheckoutService();
        $data = $checkoutService->checkout->getData();

        if (Auth::check()) {
            $data['user'] = Auth::user();
            if (! $this->form->phone) {
                $this->form->phone = Auth::user()?->phone_number;
            }
            if (! $this->form->fullname && Auth::user()?->name) {
                $this->form->fullname = Auth::user()->name;
            }
            $data['suspended_orders'] = $this->getUserSuspendedOrders();
        }

        $data['payment_gateways'] = get_payment_gateways();

        if ($data['total'] == 0 && $data['total_discount'] >= $data['cart_total']) {
            $wallet_class = WalletPaymentGateway::class;
            $this->form->payment_gateway = $wallet_class;
            $wallet = \App\Facades\Payment::getGateway($wallet_class);
            $wallet->description = 'پرداخت ' . format_price($data['cart_total']) . ' ' . $wallet->description;
            $wallet->description .= ' - پس از ثبت سفارش ' . format_price($data['total_discount'] - $data['cart_total']) . ' در کیف پول شما باقی خواهد ماند.';
            $data['payment_gateways'] = [$wallet_class => $wallet];
        }

        return view(
            'livewire.show-checkout',
            array_merge($data, [
                'active_carriers' => $checkoutService->getActiveCarriers(),
                'address_required' => $this->form->isAddressRequired(),
                'current_carrier' => $checkoutService->checkout->getCurrentCarrier(),
                'total_weight' => $checkoutService->checkout->getOrderTotalWeight(),
            ])
        )->with('cart', cart())->title(__('Check out'));
    }
}
