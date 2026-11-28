<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Exceptions\ProductStockUnavailable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Shipment;
use App\Models\User;
use Error;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Facades\CauserResolver;
use App\Facades\DiscountControl;
use App\Models\Transaction;
use App\Services\Cart\CartService;
use App\Services\Checkout\Checkout;

class OrderService
{
    protected Order $order;
    protected array $items = [];
    protected array $newItems = [];
    protected ?CartService $cart = null;
    public Collection $products;
    /**
     * Create a new class instance.
     */
    protected function __construct(
        // array|Collection|SupportCollection $items
    )
    {
        // if (gettype($items) === 'array') {
            
        // }
    }

    public function refreshCart(?Order $order = null)
    {
        if (! $this->cart) {
            throw new Exception('Cart was not passed to OrderService');
        }
        return $this->fresh($this->cart->toArray()['items'], $this->order);
    }

    public function fresh(array $rawOrderItems, ?Order $order = null)
    {
        if ($order) {
            $this->order = $order;
            $this->items = $order->items()->get()->pluck('quantity', 'product_id')->toArray();
        } else {
            $this->order = new Order();
        }

        foreach ($rawOrderItems as $key => $value) {
            $prev = $this->items[$key] ?? 0;
            $this->items[$key] = $prev + $value;
        }

        $this->newItems = $rawOrderItems;

        $this->products = Product::whereIn('id', array_keys($this->items))->get();

        return $this;
    }

    public static function fromCart(CartService $cart, ?Order $order = null)
    {
        $class = self::fromRawItems($cart->toArray()['items'], $order);
        $class->cart = $cart;
        $class->order->type = $cart->isAffiliate() ? OrderType::AFFILIATE_ORDER : OrderType::CUSTOMER_ORDER;
        return $class;
    }

    public static function fromRawItems(array $rawOrderItems, ?Order $order = null)
    {
        return new self()->fresh($rawOrderItems, $order);
    }

    public function setOrderNotes(string $notes)
    {
        $this->order->notes = $notes;
    }

    protected function getProductById(int|string $productId): ?Product
    {
        return $this->products->firstWhere('id', $productId);
    }

    public function checkQuantity()
    {
        foreach ($this->newItems as $id => $quantity) {
            $p = $this->getProductById($id);
            $exception = null;

            if (! $p) {
                $exception = (new ModelNotFoundException)->setModel(
                    Product::class, array_diff([$id], array_keys($this->items))
                );           
            }

            if ($p->available_stock < $quantity) {
                $exception = new ProductStockUnavailable($p);
            }

            if ($exception) throw $exception;
        }
        return $this;
    }

    public function getUnavailableNewItems(): Collection
    {
        $filtered = [];
        foreach ($this->newItems as $id => $quantity) {
            $p = $this->getProductById($id);
            if (! $p) {
                throw (new ModelNotFoundException)->setModel(
                    Product::class, array_diff([$id], array_keys($this->items))
                );
            }
            if ($p->available_stock < $quantity) {
                $filtered[] = $p->id;
            }
        }
        return $this->products->filter(fn($x) => in_array($x->id, $filtered));
    }

    public function getOrderItemsCollection(bool $onlyNewItems = false)
    {
        $items = $onlyNewItems ? $this->newItems : $this->items;
        return collect($items)->map(function($quantity, $productId) {
            $product = $this->getProductById($productId);
            $order_item = new OrderItem([
                'product_id' => $product->getKey(),
                'quantity' => $quantity,
                'unit_price' => $this->cart?->isAffiliate() ? $product->affiliate_price : $product->price,
                'unit_discount' => $this->cart?->isAffiliate() ? 0 : $product->discount_amount
            ]);
            return $order_item;
        });
    }

    protected function getOrderState()
    {
        $items = $this->getOrderItemsCollection();

        $shipping_total = 0;

        $total_discount = 0;

        if ($this->order->getKey()) {
            $total_discount = $this->order->discounts()->get()->map(fn($d) => $d->pivot->total)->sum();
        }
        $subtotal = $items->sum(fn(OrderItem $x) => $x->total);

        return [
            'subtotal' => $subtotal,
            'total_discount' => $total_discount,
            'shipping_total' => $shipping_total,
            'total' => ($subtotal + $shipping_total) - $total_discount,
            'total_weight' => $items->map(fn(OrderItem $x) => $this->getProductById($x->product_id)->weight * $x->quantity)->sum(),
            'status' => OrderStatus::PENDING
        ];
    }

    public function markOrderAsFinalized()
    {
        if ($this->order->mutable_until) {
            $this->order->mutable_until = now();
        }
        return $this;
    }

    public function makeOrderMutable()
    {
        if ($this->order->mutable_until) {
            throw new Error('The order is already mutable');
        }
        $this->order->mutable_until = now()->addWeek()->setHour(0)->setMinute(0)->setSecond(0);
        return $this;
    }

    public function save(Checkout $checkout): Order
    {
        $shipment = $checkout->shipment;
        $user = $checkout->user;
        $checkoutData = $checkout->getData();
        
        try {
            DB::beginTransaction();
            $products = Product::whereIn('id', array_keys($this->newItems))->lockForUpdate()->get();

            $this->checkQuantity();
            $this->order->fill($this->getOrderState());

            if ($shipment) {
                $cost = $shipment->total ?: 0;
                $this->order->fill([
                    'total' => ($this->order->total + $cost),
                    'shipping_total' => $cost,
                ]);
            }

            $order = $this->order;

            $attachableDiscounts = [];

            if ($checkout->discounts->count() > 0) {
                $total_discount = $checkoutData['total_discount'];
                $total = $checkoutData['total'];
                if ($checkout->mutable_order_id) {
                    $total_discount += $order->total_discount;
                    $total += $order->total;
                }
                $order->fill([
                    'total_discount' => $total_discount,
                    'total' => $total,
                    // needs to be checked when order is repeated
                    'shipping_total' => $checkoutData['shipping_total']
                    // max(0, $order->shipping_total - $checkoutData['shipping_discount'])
                ]);

                $attachableDiscounts = $checkout->discounts->mapWithKeys(fn($item) => [
                    $item->id => ['total' => $item->applied_amount, 'user_id' => $user->getKey()]
                ])->toArray();
            }

            if (! $order->getKey()) {
                $order = $user->orders()->save($this->order);
            }

            if ($order->isDirty()) $order->save();

            if (count($attachableDiscounts)) {
                if ($checkout->mutable_order_id) {
                    $order->discounts()->attach($attachableDiscounts);
                } else {
                    $order->discounts()->sync($attachableDiscounts);
                }
            }

            activity_log_causer_block($order, function() use($products, $shipment, $order) {
                foreach ($products as $product) {
                    $product->increment('reserved', $this->newItems[$product->getKey()]);
                }
                if ($shipment) {
                    $order->shipment()->save($shipment);
                }
                $order->items()->saveMany($this->getOrderItemsCollection(onlyNewItems: true));
            });

            // add to credit in special cases of order-based discounts
            if ($checkoutData['total'] == 0 && $checkoutData['total_discount'] >= $checkoutData['cart_total']) {
                $user->changeCredit($checkoutData['total_discount']);
            }
            DB::commit();
            return $order;
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public static function cancelOrder(Order $order)
    {
        DB::transaction(function() use($order) {
            if ($order->status !== OrderStatus::CANCELLED) {
                $order->updateQuietly(['status' => OrderStatus::CANCELLED]);
            }
            $items = $order->items()->unpaid()->get();
            $products = Product::whereIn('id', $items->map(fn($x) => $x->product_id))->lockForUpdate()->get();
            activity_log_causer_block($order, function() use($products, $items) {
                foreach ($items as $item) {
                    $product = $products->firstWhere('id', $item->product_id);
                    $product->decrement('reserved', $item->quantity);
                }
            });
        }, 3);
    }

    public static function approveOrder(Order $order)
    {
        DB::transaction(function() use($order) {
            $items = $order->items()->unpaid()->get();
            $products = Product::whereIn('id', $items->map(fn($x) => $x->product_id))->lockForUpdate()->get();
            activity_log_causer_block($order, function() use($products, $items) {
                foreach ($items as $item) {
                    $product = $products->firstWhere('id', $item->product_id);
                    $product->decrement('reserved', $item->quantity);
                    $product->decrement('stock', $item->quantity);
                    $item->update([
                        'is_paid_for' => true
                    ]);
                }
            });
        }, 3);
    }

    public static function retractMutableOrder(Order $order)
    {
        DB::transaction(function() use($order) {
            $order = Order::lockForUpdate()->find($order->getKey());
            
            $unpaidItems = $order->items()->unpaid()->get();
            $products = Product::whereIn('id', $unpaidItems->map(fn($x) => $x->product_id))->lockForUpdate()->get();

            activity_log_causer_block($order, function() use($products, $unpaidItems) {
                foreach ($unpaidItems as $item) {
                    $product = $products->firstWhere('id', $item->product_id);
                    $product->decrement('reserved', $item->quantity);
                }
            });
            
            // detaching item discounts
            $order->discounts()->wherePivot('created_at', '>=', $unpaidItems->first()->created_at)->detach();

            // deleting unpaid items
            $order->items()->unpaid()->delete();

            $items = $order->items()->get();
            $products = Product::whereIn('id', $items->map(fn($x) => $x->product_id))->lockForUpdate()->get();
            $get_product = fn($id) => $products->firstWhere('id', $id);

            $total_discount = $order->discounts()->get()->map(fn($d) => $d->pivot->total)->sum();

            $order->shipment()->update([
                'carrier_class' => null,
                'cost' => null,
                'discount' => null
            ]);

            $order->fill([
                'subtotal' => $items->sum(fn(OrderItem $x) => $x->total),
                'total_discount' => $total_discount,
                'shipping_total' => 0,
                'total' => $items->map(fn(OrderItem $x) => $x->total)->sum() - $total_discount,
                'total_weight' => $items->map(fn(OrderItem $x) => $get_product($x->product_id)->weight * $x->quantity)->sum(),
                'status' => OrderStatus::SUSPENDED,
                'mutable_until' => $order->created_at->addWeek()->setHour(0)->setMinute(0)->setSecond(0)
            ])->saveQuietly();
        });
    }
}
