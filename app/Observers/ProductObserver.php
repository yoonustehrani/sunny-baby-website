<?php

namespace App\Observers;

use App\Enums\ProductType;
use App\Events\ProductLowStock;
use App\Events\ProductOutOfStock;
use App\Jobs\RecountVariableProductStock;
use App\Models\Product;
use Illuminate\Support\Facades\Cache;

class ProductObserver
{
    protected static function forgetNewArrivals()
    {
        Cache::forget(Product::$newArrivalsKey);
    }

    protected static function decideOnProductCaches(Product $product)
    {
        $latestIds = Product::forShopList()->select('id')->latest()->take(12)->pluck('id');
        if ($latestIds->contains($product->getKey())) {
            self::forgetNewArrivals();
        }
    }

    public function creating(Product $product)
    {
        if ($product->type !== ProductType::VARIANT) {
            if (! $product->slug) {
                $product->slug = str_replace(' ', '-', $product->title);
            }
        } else {
            $product->slug = null;
        }
    }

    public function saving(Product $product): void
    {
        if ($product->low_stock_count == 0) {
            $product->low_stock_count = null;
        }        
    }

    /**
     * Handle the Product "created" event.
     */
    public function created(Product $product): void
    {
        if ($product->isVariant()) {
            $product->categories()->sync($product->parent()->first()->categories()->pluck('id'));
        }
        if ($product->is_active) {
            self::forgetNewArrivals();
        }
    }

    /**
     * Handle the Product "updated" event.
     */
    public function updated(Product $product): void
    {
        if ($product->wasChanged('stock')) {
            if ($product->stock == 0) {
                ProductOutOfStock::dispatch($product);
            }
            if (!is_null($product->low_stock_count) && $product->stock <= $product->low_stock_count) {
                ProductLowStock::dispatch($product);
            }
            if ($product->type === ProductType::VARIANT) {
                RecountVariableProductStock::dispatch($product->parent_id);
            }
        }
        if ($product->wasChanged('brand_id')) {
            $product->variants()->update([
                'brand_id' => $product->brand_id,
            ]);
        }
        self::decideOnProductCaches($product);
    }

    /**
     * Handle the Product "deleted" event.
     */
    public function deleted(Product $product): void
    {
        self::decideOnProductCaches($product);
    }

    /**
     * Handle the Product "restored" event.
     */
    public function restored(Product $product): void
    {
        self::decideOnProductCaches($product);
    }

    /**
     * Handle the Product "force deleted" event.
     */
    public function forceDeleted(Product $product): void
    {
        self::decideOnProductCaches($product);
    }
}
