<?php

namespace App\Exceptions;

use App\Models\Product;
use Exception;

class ProductNotFoundException extends Exception
{
    public function __construct(public Product $product)
    {
        $title = $product->title ?: $product->parent->title;

        parent::__construct(__("Product :title was not found", ['title' => $title]));
    }
}
