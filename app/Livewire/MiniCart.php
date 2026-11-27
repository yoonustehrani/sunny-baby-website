<?php

namespace App\Livewire;

use App\Facades\Cart;
use App\Facades\Swal;
use App\Traits\InteractsWithCart;
use App\Traits\LivewireAlerts;
use Livewire\Attributes\On;
use Livewire\Component;

class MiniCart extends Component
{
    use InteractsWithCart;

    // public function mount()
    // {
    //     $this->fresh();
    // }

    #[On('add-to-cart')]
    public function addToCart(string $productId)
    {
        try {
            cart()->update($productId, 1);
            $this->dispatch('cart-updated');
            $this->dispatch('cart-updated-product.' . $productId);
            $this->alert(Swal::success(__("Added to cart")));
        } catch (\Throwable $th) {
            $this->alert(Swal::error($th->getMessage()));
        }
    }

    // #[On('cart-updated')]
    // public function fresh()
    // {
    //     $this->cart_items = Cart::all();
    //     $this->sums = Cart::sums();
    // }

    // public function clear()
    // {
    //     Cart::clear();
    // }

    public function render()
    {
        return view('livewire.mini-cart', $this->getData());
    }
}
