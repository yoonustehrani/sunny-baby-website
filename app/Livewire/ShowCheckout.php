<?php

namespace App\Livewire;

use App\Enums\CheckoutType;
use App\Enums\DiscountMethod;
use App\Enums\DiscountTargetType;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Exceptions\ProductStockUnavailable;
use App\Facades\Cart;
use App\Livewire\Forms\CheckoutForm;
use App\Livewire\Pages\ShowCart;
use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Traits\CheckoutFormControllers;
use App\Traits\LivewireAlerts;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Attributes\Session;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[On('cart-updated')]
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
        if (Cart::count() == 0) {
            $this->redirect(ShowCart::class);
        }
        if ($this->form->note == '') {
            $this->form->note = Cart::toArray()['meta']['note'] ?? '';
        }
        if (! isset($this->form->discounts)) {
            $this->form->discounts = collect([]);
        }
    }

    public function updated($property)
    {
        switch ($property) {
            case 'form.checkout_type':
                $this->form->mutable_order_id = null;
                break;
        }
    }

    protected function getUserSuspendedOrders(): null|Collection
    {
        if(! Auth::check()) return null;
        /**
         * @var \App\Models\User $user
         */
        $user = Auth::user();
        return $user->orders()->suspended()->mutable()->get();
    }
    
    public function submit()
    {
        $this->form->validate();
        if (! Auth::check() && $this->form->checkout_type == CheckoutType::ADD_TO_PREVIOUS_ORDER) {
            $this->alert("برای افزودن به سبد خرید قبلی باید وارد حساب شده باشید", 'error');
            return;
        }

        $user = Auth::user() ?: User::firstOrCreate(
            ['phone_number' => $this->form->phone],
            ['name' => $this->form->fullname]
        );

        // Registering Order
        try {
            $cart = CartService::getInstance();
            $order = isset($this->form->mutable_order_id) && $this->form->checkout_type == CheckoutType::ADD_TO_PREVIOUS_ORDER
                ? Order::findOrFail($this->form->mutable_order_id)
                : null;

            $orderService = OrderService::fromCart($cart, $order);
            $orderService->checkQuantity();


            switch ($this->form->checkout_type) {
                case CheckoutType::MUTABLE_ORDER:
                    $orderService->makeOrderMutable();
                    break;
                case CheckoutType::ADD_TO_PREVIOUS_ORDER:
                    if ($this->form->finalize) {
                        $order->mutable_until = now();
                    }
                    break;
            }

            // Setting Shipment
            $shipment = null;
            if ($this->form->isAddressRequired()) {
                $address = $user->addresses()->save($this->form->getAddress());
                $shipment_cost = $this->form->carrier_class ? 
                    get_carrier($this->form->carrier_class, $this->form->getAddressForShipment(), $this->getOrderTotalWeight())->calculate()
                    : null;
                $shipment = $order?->shipment ?: new Shipment();
                $shipment->fill([
                    'address_id' => $address->id,
                    'carrier_class' => $this->form->carrier_class,
                    'cost' => $shipment_cost
                ]);
            }

            $orderService->setOrderNotes($this->form->note);
            // Saving the order (+ items and shipment)
            $order = $orderService->save($user, $shipment);

            // Resetting the form
            $this->form->reset();

            try {
                // Redirecting to payment service
                return $this->redirectRoute('orders.pay', ['order' => $order]);
            } catch (\Throwable $th) {
                return $this->redirectRoute('user-account.orders');
            }
        } catch(ProductStockUnavailable $th) {
            $product = $th->product;
            $action = 'کسر';
            if ($product->available_stock == 0) {
                Cart::remove($product->getKey());
                $action = 'حذف';
            } else {
                Cart::update($product->getKey(), $product->available_stock);
            }
            $this->alert($th->getMessage() . '. ' . "از سبد شما $action شد.", 'error');
        } catch(ModelNotFoundException $th) {
            $this->alert($th->getMessage());
        } catch (\Throwable $th) {
            throw $th;
            // Log::error($th->getMessage());
            // $this->alert('خطای سرور', 'error');
        }
    }

    public function getOrderTotalWeight(): int
    {
        $weight = Cart::getTotalWeight();
        if ($this->form->mutable_order_id && $this->form->finalize && $this->form->checkout_type == CheckoutType::ADD_TO_PREVIOUS_ORDER) {
            $previous_order = Order::find($this->form->mutable_order_id);
            $weight += $previous_order->total_weight;
        }
        return $weight;
    }

    public function getCheckoutData(): array
    {
        $data = [
            'cart_total' => Cart::sums()['total'],
            'shipping_total' => 0,
            'total_discount' => 0,
            'total' => 0
        ];
        if ($this->form->carrier_class && $this->form->getAddressForShipment()) {
            if (($this->form->finalize && $this->form->checkout_type == CheckoutType::ADD_TO_PREVIOUS_ORDER) || $this->form->checkout_type == CheckoutType::DEFAULT) {
                $data['shipping_total'] = get_carrier($this->form->carrier_class, $this->form->getAddressForShipment(), $this->getOrderTotalWeight())->calculate();
            }
        }
        
        $data['total'] = array_sum($data);
        
        if ($this->form->discounts->count() > 0) {
            $data['order_discount'] = 0;
            $data['shipping_discount'] = 0;
            $this->form->discounts->each(function(Discount $discount) use(&$data) {
                $amount = 0;

                switch ($discount->target) {
                    case DiscountTargetType::ORDER:
                        $key = 'order_discount';
                        $base = $data['cart_total'];
                        break;
                    case DiscountTargetType::SHIPPING:
                        $key = 'shipping_discount';
                        $base = $data['shipping_total'];
                        break;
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
            });
            if ($data['order_discount'] > $data['cart_total']) {
                $data['order_discount'] = $data['cart_total'];
            }
            
            if ($data['shipping_discount'] > $data['shipping_total']) {
                $data['shipping_discount'] = $data['shipping_total'];
            }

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

    public function render()
    {
        if (Cart::count() == 0) {
            $this->redirect(ShowCart::class);
        }
        $data = $this->getCheckoutData();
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
        return view('livewire.show-checkout', $data)
            ->with('address_required', $this->form->isAddressRequired())
            ->with('total_weight', $this->getOrderTotalWeight())
            ->with(
                'payment_gateways',
                get_payment_gateways()
            )
            ->title(__('Check out'));
    }
}
