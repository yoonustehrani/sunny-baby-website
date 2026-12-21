<?php

namespace App\Livewire;

use App\Models\Product;
use App\Traits\HasProductRowSkeleton;
use Livewire\Component;

class NewArrivalsSection extends Component
{
    use HasProductRowSkeleton;
    
    public function render()
    {
        return view('livewire.new-arrivals-section', [
            'products' => Product::getLatest()
        ]);
    }
}
