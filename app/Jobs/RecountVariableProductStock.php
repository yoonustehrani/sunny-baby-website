<?php

namespace App\Jobs;

use App\Enums\ProductType;
use App\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class RecountVariableProductStock implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public int|string $productId)
    {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $product = Product::find($this->productId);
        DB::transaction(function() use($product) {
            if ($product->type === ProductType::VARIABLE) {
                $variants = $product->variants()->lockForUpdate()->get();
                $sum = $variants->map(fn(Product $product) => $product->stock)->sum();
                $product->stock = $sum;
                $product->save();
            }
        });
    }
}
