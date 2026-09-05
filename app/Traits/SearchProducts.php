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
        $search = trim($this->search);

        if (preg_match('/[0-9]{3,}/', $search)) {
            $query = Product::query()->forShopList()->where('sku', 'like', "{$search}%")->orderBy('sku')->take(3);
        } else {
            $query = strlen($search) > 2 
            ? Product::search($search)->orderBy('updated_at', 'desc')->take($limit)
            : Product::query()->forShopList()->orderBy('updated_at', 'desc')->take(3);

            if ($onlyId) {
                return collect($query->raw()['hits'])->pluck('id');
            }
        }

        return Cache::remember("search-products-limit-{$limit}" . md5($search) ?: 'default-search-results-products', 60, function() use(&$query) {
            $results = $query->get();
            $results->load('cover_images.file', 'cover_image.file', 'variants');
            return $results;
        });
    }
}
