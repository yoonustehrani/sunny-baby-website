<?php

namespace App\Livewire\Affiliate;

use App\Traits\ProductList;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.affiliate')]
class CreateOrder extends Component
{
    use ProductList;

    public int $perPage = 10;

    public function updatedFilters(): void
    {
        $this->resetPage();
    }

    public function updatedBrand(): void
    {
        $this->resetPage();
    }

    public function updatedCats(): void
    {
        $this->resetPage();
    }

    public function updatedOrderBy(): void
    {
        $this->resetPage();
    }

    public function updatedOnlyInStock(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        // dd($this->getMetaData());
        return view('livewire.affiliate.create-order', $this->getMetaData())
            ->with('products', $this->getProducts(with: ['variants' => function($q) {
                $q->with('cover_images', 'variant_features.variables');
            }, 'cover_images']))
        ->title(__('New Order'));
    }
}
