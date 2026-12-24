<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ShowProductController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, string $slug)
    {
        $product = Product::whereSlug($slug)->active()->firstOrFail();
        // 'categories', 
        $product->load(['descriptors', 'variables.feature', 'variants.variables']);

        $gallery = collect([]);
        $gallery->push(...$product->gallery()->get());

        if ($gallery->isEmpty()) {
            $gallery->push(...$product->cover_images()->get());
        }

        if ($product->isVariable()) {
            $product->load([
                'variant_features' => fn($q) => $q->with('variables', 'feature'),
                'variants' => fn($q) => $q->with('variables', 'cover_image')
            ]);
            $gallery->push(...$product->variants->pluck('cover_image'));
        }

        $productImage = $gallery->unique('mediable_id')->pluck('file_id', 'mediable_id')->toArray();

        $gallery = $gallery->unique('file_id')->filter();

        $product->fresh();

        return view('pages.product-detail', compact('product', 'gallery', 'productImage'));
    }
}
