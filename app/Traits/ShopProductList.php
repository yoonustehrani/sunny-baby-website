<?php

namespace App\Traits;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\{Cursor, CursorPaginator, Paginator};
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

trait ShopProductList
{
    use ProductList;

    #[Url(except: '')]
    public string $brand = '';

    public Collection $products;
    public ?string $nextPage = null;
    public ?bool $hasMorePages = null;
    public int $perPage = 16;
    
    public function updated($propertyName, $value)
    {
        $this->nextPage = null;
        $this->hasMorePages = null;
        $this->products = $this->products->empty();
        $this->loadMore();
    }


    public function mount()
    {
        $this->loadMore();
    }

    public function loadMore()
    {
        if ($this->hasMorePages === false) {
            return;
        }
        $products = $this->getProducts(with: [], paginator: Paginator::class, page: $this->nextPage);
        $this->products = isset($this->products) ? $this->products->push(...$products->items()) : $products->getCollection();
        $this->nextPage = $products->currentPage() + 1;
        $this->hasMorePages = $products->hasMorePages();
        $this->products->load(['variants', 'cover_images.file']);
    }

    public function unsetBrand()
    {
        $this->brand = '';
        $this->updated('brand', $this->brand);
    }

    public function getBrands()
    {
        $filteredProducts = $this->productFilterQuery()
            ->select([
                'products.id',
                'products.brand_id',
            ]);

        return Brand::with('logo.file')
            ->select(
                'brands.*',
                DB::raw('COUNT(p.id) as results_count')
            )
            ->joinSub(
                $filteredProducts,
                'p',
                function ($join) {
                    $join->on(
                        'brands.id',
                        '=',
                        'p.brand_id'
                    );
                }
            )
            ->groupBy('brands.id')
            ->get();
    }
}
