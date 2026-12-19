<?php

namespace App\Livewire\Pages;

use App\Models\Category;
use App\Traits\ShopProductList;
use Livewire\Component;

class CategoryProducts extends Component
{
    use ShopProductList;

    public Category $category;

    public function mount(string $slug)
    {
        $this->category = Category::whereSlug($slug)->firstOrFail();
        $this->loadMore();
    }

    public function render()
    {
        return view('livewire.pages.shop', array_merge(['brands' => collect([])], $this->getMetaData()))
            ->with('topCategories', Category::getChildren($this->category->getKey()))
            ->title('دسته بندی محصولات: ' . $this->category->name);
    }
}
