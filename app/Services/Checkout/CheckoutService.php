<?php

namespace App\Services\Checkout;

use App\Enums\CheckoutType;
use App\Enums\OrderStatus;
use App\Enums\ShipmentPayType;
use App\Exceptions\ProductStockUnavailable;
use App\Exceptions\SwalException;
use App\Facades\Shipping;
use App\Facades\Swal;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\OrderService;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;

class CheckoutService
{
    public Checkout $checkout;
    public null|int|string $repeatedOrderId = null;

    public function __construct()
    {
        $this->checkout = Checkout::getInstance();
    }

    public function isAddressRequired()
    {
        return $this->checkout->type !== CheckoutType::ADD_TO_PREVIOUS_ORDER || $this->checkout->finalize;
    }

    public function getActiveCarriers(): ?Collection
    {
        if ($this->checkout->address
            && (
                $this->checkout->type == \App\Enums\CheckoutType::DEFAULT  
                || ($this->checkout->type == \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER && $this->checkout->finalize)
            )
        ) {
            return collect(Shipping::carriers())
                ->map(fn($x) => $this->checkout->getCarrier($x))
                ->filter(fn($x) => $x->isActive())
                ->keyBy(fn($x) => $x::class);
        }
        return null;
    }

    public function process(): OrderService
    {
        $this->checkSubmitRateLimit();
        $this->checkLoginRequired();
        $this->checkForRepeatedOrder();
        $this->checkIfCartDefined();
        // Creating OrderService
        try {
            if ($this->repeatedOrderId) {
                $order = Order::findOrFail($this->repeatedOrderId);
                if ($order->status !== OrderStatus::PENDING) {
                    throw new SwalException(
                        Swal::error('دوباره تلاش کنید.')->title('خطایی رخ داد')
                    );
                }
                $orderService = OrderService::fromRawItems([], $order);
            } else {
                $order = isset($this->checkout->mutable_order_id) && $this->checkout->type == CheckoutType::ADD_TO_PREVIOUS_ORDER
                    ? Order::findOrFail($this->checkout->mutable_order_id)
                    : null;

                $orderService = OrderService::fromCart($this->checkout->cart, $order);
                $orderService->checkQuantity();
                switch ($this->checkout->type) {
                    case CheckoutType::MUTABLE_ORDER:
                        $orderService->makeOrderMutable();
                        break;
                    case CheckoutType::ADD_TO_PREVIOUS_ORDER:
                        if ($this->checkout->finalize) {
                            $order->mutable_until = now();
                        }
                        break;
                }
            }
            

            $checkoutData = $this->checkout->getData();

            // Setting Shipment
            $shipment = null;
            if ($this->isAddressRequired()) {
                $address = $this->checkout->user->addresses()->save($this->checkout->address);
                $shipment_cost = $checkoutData['shipping_total'];
                $shipment = $order?->shipment ?: new Shipment();
                $shipment->fill([
                    'address_id' => $address->id,
                    'carrier_class' => $this->checkout->carrier_class,
                    'cost' => $shipment_cost,
                    'discount' => $checkoutData['shipping_discount'] ?? 0,
                ]);
            }

            if ($this->checkout->finalize) {
                $shipment_cost = $checkoutData['shipping_total'];
                $shipment = $order->shipment;
                $shipment->fill([
                    'carrier_class' => $this->checkout->carrier_class,
                    'cost' => $shipment_cost,
                    'discount' => $checkoutData['shipping_discount'] ?? 0,
                ]);
            }

            if ($shipment) {
                $shipment->fill([
                    'pay_type' => $this->checkout->getCurrentCarrier()?->pay_type ?: ShipmentPayType::FREIGHT_FORWARD
                ]);
            }

            $this->checkout->setShipment($shipment);

            return $orderService;
        } catch(ProductStockUnavailable $th) {
            $product = $th->product;
            $action = 'کسر';
            if ($product->available_stock == 0) {
                $this->checkout->cart->remove($product->getKey());
                $action = 'حذف';
            } else {
                $this->checkout->cart->update($product->getKey(), $product->available_stock);
            }

            throw new SwalException(
                Swal::error($th->getMessage() . '. ' . "از سبد شما $action شد.")->noTimer()
            );
        } catch(ModelNotFoundException $th) {
            throw new SwalException(
                Swal::error($th->getMessage())->title('خطا')->noTimer()
            );
        } catch (\Throwable $th) {
            Log::error($th->getMessage());
            throw new SwalException(
                Swal::error($th->getMessage())->title('خطا')->noTimer()
            );
        }
    }

    protected function placeOrder()
    {
        
    }

    protected function checkForRepeatedOrder(): void
    {
        if ($prevOrders = $this->checkout->user->orders()->where('status', OrderStatus::PENDING)->get()) {
            if ($prevOrders->count() > 3) {
                throw new SwalException(
                    Swal::error('لطفا پس از تعیین تکلیف سفارش های تسویه نشده قبلی اقدام به ثبت سفارش جدید کنید.')
                        ->title('شما از قبل چند سفارش در انتظار پرداخت دارید.')
                        ->html()
                        ->noTimer()
                );
            }
            // Checking previous unpaid orders
            foreach ($prevOrders as $prevOrder) {
                $prevCart = $prevOrder->items()->unpaid()->pluck('quantity', 'product_id')->toArray();
                // Cart?
                $newCart = $this->checkout->cart->getItems()->toArray();
                ksort($prevCart);
                ksort($newCart);
                // if unpaid items of the prevOrder are the very current cart
                if ($prevCart == $newCart) {
                    // if prevOrder is mutable and is not form->mutable_order_id
                    if (!is_null($prevOrder->mutable_until) && $prevOrder->getKey() != $this->checkout->mutable_order_id) {
                        continue;
                    }
                    // break out of foreach to pay the pending order that is the same as current cart
                    $this->repeatedOrderId = $prevOrder->getKey();
                    break;
                } else {
                    throw new SwalException(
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
            }
        }
    }

    protected function checkSubmitRateLimit(): void
    {
        $methodRatelimitKey = 'checkout-submit:' . request()->ip();
        if (RateLimiter::tooManyAttempts($methodRatelimitKey, 8)) {
            $seconds = RateLimiter::availableIn($methodRatelimitKey);
            throw new SwalException(
                Swal::error("{$seconds} ثانیه دیگر تلاش کنید.")->title('درخواست بیش از حد')->toast()
            );
        }
        RateLimiter::increment($methodRatelimitKey, 60);
    }

    protected function checkLoginRequired(): void
    {
        if (! Auth::check() && $this->checkout->type == CheckoutType::ADD_TO_PREVIOUS_ORDER) {
            throw new SwalException(Swal::error("برای افزودن به سبد خرید قبلی باید وارد حساب شده باشید"));
        }
    }

    protected function checkIfCartDefined(): void
    {
        if (! isset($this->checkout->cart)) {
            throw new Exception('No cart defined');
        }
    }
}