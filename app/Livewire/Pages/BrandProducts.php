<?php

namespace App\Livewire\Pages;

use App\Models\Brand;
use App\Traits\ShopProductList;
use Livewire\Component;

class BrandProducts extends Component
{
    use ShopProductList;

    public Brand $pageBrand;

    public function mount(string $slug)
    {
        $this->pageBrand = Brand::whereSlug($slug)->firstOrFail();
        $this->brand = $this->pageBrand->getKey();
        $this->loadMore();
    }

    public function render()
    {
        // $topCategories = Category::with('image')->where('parent_id', $this->category->getKey())->get();
        return view('livewire.pages.shop', array_merge(['brands' => collect([])], $this->getMetaData()))
            // ->with('topCategories', $topCategories)
            ->title('محصولات برند ' . $this->pageBrand->name);
    }
}
