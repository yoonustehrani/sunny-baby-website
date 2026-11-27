<?php

namespace App\Services\Cart;

use App\Models\Mediable;
use App\Models\Product;

readonly class CartItem
{
    public ?string $title;
    public ?string $url;

    public function __construct(
        public Product $product,
        public int $quantity,
    ) {
        $slug = $this->product->isVariant() ? $this->product->parent->slug : $this->product->slug;
        $this->url = route('products.show', ['slug' => $slug]);

        $title = $this->product->title;
        if (!$title && $this->product->isVariant()) {
            $title = $this->product->parent->title;
            $title .= ' - ';
            $title .= implode('، ', $this->product->variables->map(fn($option) => $option->label)->toArray());
        }
        $this->title = $title;
    }

    public function getImage(): ?Mediable
    {
        $image = $this->product->cover_images->count() > 0 ? $this->product->cover_images->first() : $this->product->cover_image;
        if(!$image && $this->product->parent_id) {
            $image = $this->product->parent->cover_images->first();
        }
        return $image;
    }

    public function weight(): float|int
    {
        return $this->quantity * ($this->product->weight ?? 0);
    }

    public function unitPrice(bool $isAffiliate = false): float|int
    {
        $priceKey = $isAffiliate ? 'affiliate_price' : 'price';

        return $this->product->{$priceKey} ?? 0;
    }

    public function subtotal(bool $isAffiliate = false): float|int
    {
        return $this->quantity * $this->unitPrice($isAffiliate);
    }

    public function discountTotal(bool $isAffiliate = false): float|int
    {
        if ($isAffiliate || !$this->product->is_discounted) {
            return 0;
        }

        return $this->quantity * ($this->product->discount_amount ?? 0);
    }

    public function total(bool $isAffiliate = false)
    {
        return max(0, $this->subtotal($isAffiliate) - $this->discountTotal($isAffiliate));
    }
}