<?php

namespace App\Traits;

use App\Exceptions\ProductStockUnavailable;
use App\Facades\Swal;
use InvalidArgumentException;
use Livewire\Attributes\On;

trait InteractsWithCart
{
    use LivewireAlerts;

    protected function getCart()
    {
        $affiliate = isset($this->affiliate) && $this->affiliate;
        return cart($affiliate);
    }

    protected function getData()
    {
        $cart = $this->getCart();
        return [
            'items' => $cart->all(),
            'isEmpty' => $cart->count() == 0,
            'sums' => $cart->sums(),
        ];
    }

    #[On('cart-updated')]
    public function refreshCart(): void
    {
        // Re-renders when external components update the cart
    }

    public function increment(int $productId): void
    {
        $this->handleCartMutation(fn () => $this->getCart()->add($productId));
    }

    public function decrement(int $productId): void
    {
        $this->handleCartMutation(fn () => $this->getCart()->sub($productId));
    }

    public function removeItem(int $productId): void
    {
        $this->handleCartMutation(fn () => $this->getCart()->remove($productId));
    }

    protected function handleCartMutation(callable $action): void
    {
        try {
            $action();
            $this->dispatch('cart-updated');
        } catch (ProductStockUnavailable $e) {
            $this->alert(Swal::error($e->getMessage()));
        } catch (InvalidArgumentException $e) {
            $this->alert(Swal::error($e->getMessage()));
        }
    }
}
