<?php

namespace App\Livewire\Pages;

use App\Livewire\ShowCheckout;
use App\Traits\InteractsWithCart;
use Livewire\Attributes\On;
use Livewire\Component;

#[On('cart-updated')]
class ShowCart extends Component
{
    use InteractsWithCart;
    
    public bool $affiliate = false;

    public function checkout(): void
    {
        $this->redirect(ShowCheckout::class, navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.show-cart', $this->getData())->title(__('Cart'));
    }
}
