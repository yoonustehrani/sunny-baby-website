<?php

namespace App\Traits;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

trait SearchProducts
{
    public string $search = '';


    public function getSearchResults(bool $onlyId = false, int $limit = 4)
    {
        $query = strlen($this->search) > 2 
            ? Product::search($this->search)->orderBy('created_at', 'desc')->take($limit)
            : Product::query()->forShopList()->orderBy('created_at', 'desc')->take(3);

        if ($onlyId) {
            return collect($query->raw()['hits'])->pluck('id');
        }
        return Cache::remember("search-products-limit-{$limit}" . md5($this->search) ?: 'default-search-results-products', 60, function() use(&$query) {
            $results = $query->get();
            $results->load('cover_images.file', 'variants');
            return $results;
        });
    }
}
