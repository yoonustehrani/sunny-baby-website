<?php

namespace App\Livewire;

use App\Facades\Cart;
use App\Facades\Swal;
use App\Models\Product;
use App\Traits\LivewireAlerts;
use Livewire\Attributes\On;
use Livewire\Component;

class MiniCartItem extends Component
{
    use LivewireAlerts;

    public Product $product;
    public int $quantity;

    protected function dispatchEvents()
    {
        $this->dispatch('cart-updated');
        $this->dispatch('cart-updated-product.' . $this->product->id);
    }

    public function add()
    {
        try {
            Cart::update($this->product->id, $this->quantity + 1);
            $this->dispatchEvents();
            $this->alert(Swal::success(__("Added to cart")));
            $this->quantity++;
        } catch (\Throwable $th) {
            $this->alert(Swal::error($th->getMessage()));
        }
    }

    public function sub()
    {
        try {
            Cart::update($this->product->id, $this->quantity - 1);
            $this->dispatchEvents();
            $this->alert(Swal::info(__("Subtracted from cart")));
            $this->quantity--;
        } catch (\Throwable $th) {
            $this->alert(Swal::error($th->getMessage()));
        }
    }

    public function remove()
    {
        try {
            Cart::remove($this->product->id);
            $this->dispatchEvents();
            $this->alert(Swal::info(__("Removed from cart")));
        } catch (\Throwable $th) {
            $this->alert(Swal::error($th->getMessage()));
        }
    }

    public function render()
    {
        return view('livewire.mini-cart-item');
    }
}
