<?php

namespace App\Livewire\Pages;

use App\Livewire\Forms\CartForm;
use App\Livewire\ShowCheckout;
use App\Traits\InteractsWithCart;
use Livewire\Attributes\On;
use Livewire\Component;

#[On('cart-updated')]
class ShowCart extends Component
{
    use InteractsWithCart;
    
    public $affiliate = true;

    // public CartForm $form;

    public function checkout(): void
    {
        $this->redirect(ShowCheckout::class, navigate: true);
    }

    public function render()
    {
        return view('livewire.pages.show-cart', $this->getData())->title(__('Cart'));
    }
}
