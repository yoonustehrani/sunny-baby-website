<?php

namespace App\Livewire;

use App\Enums\CheckoutType;
use App\Enums\DiscountMethod;
use App\Enums\DiscountTargetType;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Facades\Cart;
use App\Livewire\Forms\CheckoutForm;
use App\Livewire\Pages\ShowCart;
use App\Models\Discount;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use App\Traits\CheckoutFormControllers;
use App\Traits\LivewireAlerts;
use Illuminate\Database\Eloquent\Collection;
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
        try {
            DB::beginTransaction();
            $cart_items = Cart::toArray()['items'];
            $products = Product::whereIn('id', array_keys($cart_items))->lockForUpdate()->get();
            foreach ($products as $product) {
                if ($product->available_stock < $cart_items[$product->getKey()]) {
                    $title = $product->title ?: $product->parent->title;
                    $action = 'کسر';
                    if ($product->available_stock == 0) {
                        Cart::remove($product->getKey());
                        $action = 'حذف';
                    } else {
                        Cart::update($product->getKey(), $product->available_stock);
                    }
                    $this->alert("محصول ". $title . " موجودی کافی ندارد. از سبد شما $action شد.", 'error');
                    return;
                }
                $product->increment('reserved', $cart_items[$product->getKey()]);
            }

            $data = $this->getCheckoutData();

            $user = Auth::user() ?: User::firstOrCreate(
                ['phone_number' => $this->form->phone]
            );

            if (! $user->name) {
                $user->name = $this->form->fullname;
                $user->save();
            }

            if (isset($this->form->mutable_order_id) && $this->form->checkout_type == CheckoutType::ADD_TO_PREVIOUS_ORDER) {
                /**
                 * Altering previous order
                 */
                $order = $user->orders()->find($this->form->mutable_order_id);
                $order->status = OrderStatus::PENDING;
                $order->subtotal += $data['cart_total'];
                $order->total_discount += $data['total_discount'];
                $order->total += $data['total'];
                /**
                 * Finializing the order
                 */
                if ($this->form->finalize) {
                    $order->mutable_until = now();
                }
                $order->save();
            } else {
                /**
                 * Creating a new order
                 */
                $order = $user->orders()->save(new Order([
                    'subtotal' => $data['cart_total'],
                    'total_discount' => $data['total_discount'],
                    'total' => $data['total'],
                    'total_weight' => $this->getOrderTotalWeight(),
                    'shipping_total' => $data['shipping_total'],
                    'status' => OrderStatus::PENDING,
                    'mutable_until' => $this->form->checkout_type == CheckoutType::MUTABLE_ORDER ? now()->addWeek()->setHour(0)->setMinute(0) : null,
                    'type' => OrderType::CUSTOMER_ORDER
                ]));
            }

            /**
             * Adding items to order
             */
            $order_items = Cart::all()->map(fn($item) => new OrderItem([
                'product_id' => $item['product']->id,
                'quantity' => $item['quantity'],
                'unit_price' => $item['product']->price,
                'unit_discount' => $item['product']->is_discounted ? $item['product']->discount_amount : 0
            ]));
            $order->items()->saveMany($order_items);

            /**
             * Saving address if necessary
             */
            if (isset($data['shipping_total']) && $this->form->isAddressRequired()) {
                $address = $user->addresses()->save($this->form->getAddress());
                $order->shipment()->save(new Shipment([
                    'address_id' => $address->id,
                    'carrier_class' => $this->form->carrier_class,
                    'cost' => $data['shipping_total']
                ]));
            }

            DB::commit();
            $this->form->reset();
            Cart::clear();

            try {
                /**
                 * Redirecting to payment service
                 */
                $this->redirectRoute('orders.pay', ['order' => $order->getKey(), 'gateway' => 'zp']);
            } catch (\Throwable $th) {
                $this->redirectRoute('user-account.orders');
            }

        } catch (\Throwable $th) {
            DB::rollBack();
            Log::error($th->getMessage());
            $this->alert('خطای سرور', 'error');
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
            ->title(__('Check out'));
    }
}
