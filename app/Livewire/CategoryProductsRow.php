<?php

namespace App\Livewire;

use App\Models\Category;
use App\Traits\HasProductRowSkeleton;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class CategoryProductsRow extends Component
{
    use HasProductRowSkeleton;

    public Category $category;

    public function render()
    {
        $query = $this->category->products()->forShopList()->latest()->take(10);
        $products = Cache::remember(
            'category@' . $this->category->getKey() . ':latest-products',
            60 * 2,
            fn() => $query->with('variants', 'cover_images')->get()
        );
        return view('livewire.category-products-row', compact('products'));
    }
}
