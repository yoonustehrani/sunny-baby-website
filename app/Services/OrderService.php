<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\ProductStockUnavailable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Facades\CauserResolver;

class OrderService
{
    protected Order $order;
    protected array $items = [];
    protected array $newItems = [];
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

    public static function fromCart(CartService $cart, ?Order $order = null)
    {
        // new self(
        //     $cart->items
        // );
    }

    public static function fromRawItems(array $rawOrderItems, ?Order $order = null)
    {
        $class = new self();
        if ($order) {
            $class->order = $order;
            $class->items = $order->items()->get()->pluck('quantity', 'product_id')->toArray();
        } else {
            $order = new Order();   
        }

        foreach ($rawOrderItems as $key => $value) {
            $class->items[$key] = $value;
        }

        $class->newItems = $rawOrderItems;

        return $class;
    }

    public function checkQuantity()
    {
        $products = $this->getItemsAsProduct();
        foreach ($this->newItems as $id => $quantity) {
            $p = $products->firstWhere('id', $id);
            if (! $p) {
                throw (new ModelNotFoundException)->setModel(
                    Product::class, array_diff([$id], array_keys($this->items))
                );
            }
            if ($p->available_stock < $quantity) {
                throw new ProductStockUnavailable($p);
            }
        }
        return $this;
    }

    public function getItemsAsProduct(): Collection
    {
        return Product::whereIn('id', array_keys($this->items))->get();
    }

    public function getOrderItemsCollection()
    {
        $products = $this->getItemsAsProduct();
        return collect($this->items)->map(function($quantity, $key) use ($products) {
            $product = $products->firstWhere('id', $key);
            $order_item = new OrderItem([
                'product_id' => $product->getKey(),
                'quantity' => $quantity,
                'unit_price' => $product->price,
                'unit_discount' => $product->discount_amount
            ]);
            return $order_item;
        });
    }

    public function getOrderState()
    {
        $items = $this->getOrderItemsCollection();
        $products = $this->getItemsAsProduct();
        $get_product = fn($id) => $products->firstWhere('id', $id);

        $shipping_total = 0;
        return [
            'subtotal' => $items->map(fn(OrderItem $x) => $x->unit_price * $x->quantity)->sum(),
            'total_discount' => $items->map(fn(OrderItem $x) => $x->unit_discount * $x->quantity)->sum(),
            'shipping_total' => $shipping_total,
            'total' => $items->map(fn(OrderItem $x) => $x->total)->sum() + $shipping_total,
            'total_weight' => $items->map(fn(OrderItem $x) => $get_product($x->product_id)->weight * $x->quantity)->sum(),
        ];
    }

    public function save()
    {
        try {
            DB::beginTransaction();
            $products = Product::whereIn('id', array_keys($this->newItems))->lockForUpdate()->get();
            $this->checkQuantity();
            $previousCauser = CauserResolver::resolve();
            try {
                CauserResolver::setCauser($this->order);
                foreach ($products as $product) {
                    $product->increment('reserved', $this->newItems[$product->getKey()]);
                }
                $this->order->fill($this->getOrderState());
                $this->order->save();
                $this->order->items()->saveMany($this->getOrderItemsCollection());
            } finally {
                CauserResolver::setCauser($previousCauser);
            }
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }

    public function cancelOrderItems()
    {
        try {
            DB::beginTransaction();
            $products = Product::whereIn('id', array_keys($this->items))->lockForUpdate()->get();
            $previousCauser = CauserResolver::resolve();
            try {
                CauserResolver::setCauser($this->order);
                foreach ($products as $product) {
                    $product->decrement('reserved', $this->items[$product->getKey()]);
                }
            } finally {
                CauserResolver::setCauser($previousCauser);
            }
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }
    }
}
