<?php

namespace App\Livewire;

use App\Models\Product;
use Livewire\Component;

class NewArrivalsSection extends Component
{
    public function render()
    {
        return view('livewire.new-arrivals-section', [
            'products' => Product::getLatest()
        ]);
    }
}
