<?php

namespace App\Livewire\Pages;

use App\Models\Category;
use App\Traits\ShopProductList;
use Livewire\Component;

class Shop extends Component
{
    use ShopProductList;

    public bool $showCategoryFilters = true;

    public function render()
    {
        return view('livewire.pages.shop', array_merge(
                $this->getMetaData(),
                ['brands' => $this->getBrands()]
            ))
            ->with('topCategories', Category::getTop())
            ->title(__('Shop'));
    }
}
