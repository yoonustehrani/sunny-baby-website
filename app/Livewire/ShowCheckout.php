<?php

namespace App\Livewire;

use App\Enums\CheckoutType;
use App\Enums\OrderStatus;
use App\Exceptions\ProductStockUnavailable;
use App\Facades\Cart;
use App\Facades\DiscountControl;
use App\Facades\Payment;
use App\Facades\Shipping;
use App\Facades\Swal;
use App\Livewire\Forms\CheckoutForm;
use App\Livewire\Pages\ShowCart;
use App\Models\Discount;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\Shipping\Carrier;
use App\Traits\CheckoutFormControllers;
use App\Traits\LivewireAlerts;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\On;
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
                cartService: CartService::getInstance(),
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
        return $user->orders()->suspended()->mutable()->get();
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

    protected function alertQuestionCancellingOrder(Order $prevOrder)
    {
        $this->alert(
            Swal::question(
                sprintf("شما یک سفارش در انتظار پرداخت به شماره %s دارید. با ادامه پرداخت این فاکتور، سفارش تکمیل نشده قبلی به صورت خودکار حذف میگردد. آیا مطمعن هستید؟", $prevOrder->tracking_code)
            )
            ->mergeParams([
                'confirmButtonText' => 'بله',
                'cancelButtonText' => 'خیر',
                'buttonsStyling' => false,
                'customClass' => [
                    'confirmButton' => "btn btn-success tw:mx-1",
                    'cancelButton' =>  "btn btn-danger tw:mx-1"
                ],
                'livewire' => [
                    'confirmed' => ['retract-order', ['orderId' => $prevOrder->getKey()]],
                    // 'cancelled' => ''
                ]
            ])
        );
    }

    public function submit()
    {
        $methodRatelimitKey = 'checkout-submit:' . request()->ip();
        if (RateLimiter::tooManyAttempts($methodRatelimitKey, 8)) {
            $seconds = RateLimiter::availableIn($methodRatelimitKey);

            $this->alert(Swal::error("{$seconds} ثانیه دیگر تلاش کنید.")->title('درخواست بیش از حد')->toast());
            return;
        }

        RateLimiter::increment($methodRatelimitKey, 60);

        $this->form->phone = english_numbers($this->form->phone);
        $this->form->zip = english_numbers($this->form->zip);
        $this->form->validate();

        if (! Auth::check() && $this->form->checkout_type == CheckoutType::ADD_TO_PREVIOUS_ORDER) {
            $this->alert(Swal::error("برای افزودن به سبد خرید قبلی باید وارد حساب شده باشید"));
            return;
        }

        $user = Auth::user() ?: User::firstOrCreate(
            ['phone_number' => $this->form->phone],
            ['name' => $this->form->fullname]
        );

        $prevSamePendingOrderId = null;

        if ($prevOrders = $user->orders()->where('status', OrderStatus::PENDING)->get()) {
            if ($prevOrders->count() > 3) {
                $this->alert(
                    Swal::error('لطفا پس از تعیین تکلیف سفارش های تسویه نشده قبلی اقدام به ثبت سفارش جدید کنید.')
                        ->title('شما از قبل چند سفارش در انتظار پرداخت دارید.')
                        ->html()
                        ->noTimer()
                );
                return;
            }
            // Checking previous unpaid orders
            foreach ($prevOrders as $prevOrder) {
                $prevCart = $prevOrder->items()->unpaid()->pluck('quantity', 'product_id')->toArray();
                $newCart = Cart::getItems()->toArray();
                ksort($prevCart);
                ksort($newCart);
                // if unpaid items of the prevOrder are the very current cart
                if ($prevCart == $newCart) {
                    // if prevOrder is mutable and is not form->mutable_order_id
                    if (!is_null($prevOrder->mutable_until) && $prevOrder->getKey() != $this->form->mutable_order_id) {
                        continue;
                    }
                    // break out of foreach to pay the pending order that is the same as current cart
                    $prevSamePendingOrderId = $prevOrder->getKey();
                    break;
                } else {
                    $this->alertQuestionCancellingOrder($prevOrder);
                    return;
                }
            }
        }

        // Registering Order
        try {
            if ($prevSamePendingOrderId) {
                $order = Order::findOrFail($prevSamePendingOrderId);
                if ($order->status !== OrderStatus::PENDING) {
                    $this->alert(Swal::error('دوباره تلاش کنید.')->title('خطایی رخ داد'));
                    return;
                }
                $orderService = OrderService::fromRawItems([], $order);
            } else {
                $order = isset($this->form->mutable_order_id) && $this->form->checkout_type == CheckoutType::ADD_TO_PREVIOUS_ORDER
                    ? Order::findOrFail($this->form->mutable_order_id)
                    : null;

                $orderService = OrderService::fromCart(CartService::getInstance(), $order);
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
            }
            

            $checkoutData = $this->getCheckoutData();

            // Setting Shipment
            $shipment = null;
            if ($this->form->isAddressRequired()) {
                $address = $user->addresses()->save($this->form->getAddress());
                $shipment_cost = $checkoutData['shipping_total'];
                $shipment = $order?->shipment ?: new Shipment();
                $shipment->fill([
                    'address_id' => $address->id,
                    'carrier_class' => $this->form->carrier_class,
                    'cost' => $shipment_cost,
                    'discount' => $checkoutData['shipping_discount'] ?? 0,
                ]);
            }

            if ($this->form->finalize) {
                $shipment_cost = $checkoutData['shipping_total'];
                $shipment = $order->shipment;
                $shipment->fill([
                    'carrier_class' => $this->form->carrier_class,
                    'cost' => $shipment_cost,
                    'discount' => $checkoutData['shipping_discount'] ?? 0,
                ]);
            }

            if ($shipment) {
                $shipment->fill([
                    'is_free' => $this->freeShipping()
                ]);
            }

            $orderService->setOrderNotes($this->form->note);

            // Saving the order (+ items and shipment)
            $order = $orderService->save(
                user: $user,
                shipment: $shipment,
                discounts: $this->form->discounts
            );

            $gatewayName = array_last(explode('\\', $this->form->payment_gateway));

            $this->dispatch('payment-redirecting');
            try {
                // Redirecting to payment service
                return $this->redirectRoute('orders.pay', ['order' => $order, 'gateway' => $gatewayName]);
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
            $this->alert(
                Swal::error($th->getMessage() . '. ' . "از سبد شما $action شد.")->noTimer()
            );
        } catch(ModelNotFoundException $th) {
            $this->alert(
                Swal::error($th->getMessage())->title('خطا')->noTimer()
            );
        } catch (\Throwable $th) {
            Log::error($th->getMessage());
            $this->alert(
                Swal::error($th->getMessage())->title('خطا')->noTimer()
            );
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
            'total' => 0,
        ];

        if ($this->form->carrier_class && $this->form->getAddressForShipment()) {
            if (($this->form->finalize && $this->form->checkout_type == CheckoutType::ADD_TO_PREVIOUS_ORDER) || $this->form->checkout_type == CheckoutType::DEFAULT) {
                $data['shipping_total'] = $this->getCurrentCarrier()->calculate();
                // get_carrier($this->form->carrier_class, $this->form->getAddressForShipment(), $this->getOrderTotalWeight())
                //     ->setFreeShipping($this->freeShipping())
                //     ->calculate();
            }
        }
        
        $data['total'] = array_sum($data);
        
        if ($this->form->discounts->count() > 0) {
            $calculatedDiscounts = DiscountControl::calculateDiscounts($data['cart_total'], $data['shipping_total'], $this->form->discounts);
            
            $data = array_merge($data, $calculatedDiscounts['data']);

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

    protected function freeShipping()
    {
        return $this->form->discounts->first(fn(Discount $discount) => $discount->hasFreeShipping()) ? true : false;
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
            ->with('active_carriers', $this->getActiveCarriers())
            ->with('payment_gateways', get_payment_gateways())
            ->with('current_carrier', $this->getCurrentCarrier())
            ->title(__('Check out'));
    }

    protected function getCarrier(string $class): Carrier
    {
        return get_carrier($class, $this->form->getAddressForShipment(), $this->getOrderTotalWeight())
            ->setFreeShipping($this->freeShipping());
    }

    protected function getCurrentCarrier(): ?Carrier
    {
        if ($this->form->carrier_class) {
            return $this->getCarrier($this->form->carrier_class);
        }
        return null;
    }

    protected function getActiveCarriers(): ?SupportCollection
    {
        if ($this->form->getAddressForShipment()
            && (
                $this->form->checkout_type == \App\Enums\CheckoutType::DEFAULT  
                || ($this->form->checkout_type == \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER && $this->form->finalize)
            )
        ) {
            return collect(Shipping::carriers())
                ->map(fn($x) => $this->getCarrier($x))
                ->filter(fn($x) => $x->isActive())
                ->keyBy(fn($x) => $x::class);
        }
        return null;
    }
}
