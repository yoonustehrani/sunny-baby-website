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
        $product = Product::whereSlug($slug)->firstOrFail();
        $product->load('cover_images.file', 'categories');
        $product->load(['variants.variables']);
        $product->load('variables.feature');
        if ($product->isVariable()) {
            $product->load([
                'variant_features' => fn($q) => $q->with('variables', 'feature')
            ]);
        }
        return view('pages.product-detail', compact('product'));
    }
}
