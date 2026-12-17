<?php

namespace App\Traits;

use App\Facades\Swal;
use Livewire\Attributes\On;

trait ProductCartMethods
{
    use LivewireAlerts;

    public bool $inCart;
    public int $count;

    protected function getCart()
    {
        return affiliate_cart();
    }

    public function mount()
    {
        $this->updatedInCart();
    }
    
    public function add()
    {
        try {
            $this->getCart()->add($this->product->getKey());
            $this->alert(Swal::success(__("Added to cart"))->toast());
            $this->dispatchEvents();
        } catch (\Throwable $th) {
            $this->alert(Swal::error($th->getMessage())->toast());
        }
    }

    public function sub()
    {
        try {
            $this->getCart()->sub($this->product->getKey());
            $this->alert(Swal::success(__("Subtracted from cart"))->toast());
            $this->dispatchEvents();
        } catch (\Throwable $th) {
            $this->alert(Swal::error($th->getMessage())->toast());
        }
    }

    public function addToCart()
    {
        try {
            $this->getCart()->update($this->product->getKey(), 1);
            $this->alert(Swal::success(__("Added to cart"))->toast());
            $this->dispatchEvents();
        } catch (\Throwable $th) {
            $this->alert(Swal::error($th->getMessage())->toast());
        }
    }

    public function removeFromCart()
    {
        try {
            $this->getCart()->remove($this->product->getKey());
            $this->alert(Swal::success(__("Removed from cart"))->toast());
            $this->dispatchEvents();
        } catch (\Throwable $th) {
            $this->alert(Swal::error($th->getMessage())->toast());
        }
    }

    protected function dispatchEvents()
    {
        $this->dispatch('cart-updated');
        $this->dispatch('cart-updated-product.'. $this->product->getKey());
    }

    #[On('cart-updated-product.{product.id}')]
    public function updatedInCart()
    {
        $count = $this->getCart()->getProductQuantity($this->product->getKey());
        $this->inCart = $count > 0;
        $this->count = $count;
    }
}
