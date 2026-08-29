<?php

namespace App\Observers;

use App\Enums\ProductType;
use App\Events\ProductLowStock;
use App\Events\ProductOutOfStock;
use App\Jobs\RecountVariableProductStock;
use App\Models\Product;

class ProductObserver
{

    public function saving(Product $product): void
    {
        if ($product->low_stock_count == 0) {
            $product->low_stock_count = null;
        }
        if ($product->type !== ProductType::VARIANT) {
            if (! $product->slug) {
                $product->slug = str_replace(' ', '-', $product->title);
            }
        } else {
            $product->slug = null;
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
    }

    /**
     * Handle the Product "deleted" event.
     */
    public function deleted(Product $product): void
    {
        //
    }

    /**
     * Handle the Product "restored" event.
     */
    public function restored(Product $product): void
    {
        //
    }

    /**
     * Handle the Product "force deleted" event.
     */
    public function forceDeleted(Product $product): void
    {
        //
    }
}
