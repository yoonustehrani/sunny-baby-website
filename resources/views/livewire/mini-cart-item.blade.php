<div class="tf-mini-cart-item">
    @php
        $item = $product->parent_id ? $product->parent : $product;
        $image = $product->cover_images->count() > 0 ? $product->cover_images->first() : $product->cover_image;
        if(!$image && $product->parent_id) {
            $image = $item->cover_images->first();
        }
    @endphp
    <div class="tw:size-20 tw:overflow-hidden">
        <a href="{{ route('products.show', ['slug' => $item->slug]) }}">
            @if($image?->file)
                <img class="lazyload tw:w-full tw:aspect-square!" data-src="{{ asset($image->file->url) }}" src="{{ asset($image->file->thumbnail_url) }}" alt="">
            @endif
        </a>
    </div>
    <div class="tf-mini-cart-info">
        <a class="title link" href="{{ route('products.show', ['slug' => $item->slug]) }}">{{ $item->title }}</a>
        @if ($item->isVariable())
            <div class="meta-variant">{{ implode('، ', $product->variables->map(fn($option) => $option->label)->toArray()) }}</div>
        @endif
        @if ($product->is_discounted)
            <div class="tw:text-gray-400 tw:line-through fw-6">{{ format_price($product->price) }}</div>
            <div class="price fw-6">{{ format_price($product->discounted_price) }}</div>
        @else
            <div class="price fw-6">{{ format_price($product->price) }}</div>
        @endif
        <div class="price fw-6 tw:pt-2"><span>مجموع:</span> {{ $product->is_discounted ? format_price($product->discounted_price * $quantity) : format_price($product->price * $quantity) }}</div>
        <div class="tf-mini-cart-btns">
            <div class="wg-quantity small">
                <span class="btn-quantity minus-btn" wire:click='sub'>-</span>
                <input type="text" name="number" value="{{ $quantity }}">
                <span class="btn-quantity plus-btn" wire:click='add'>+</span>
            </div>
            <button class="tf-mini-cart-remove" wire:click='remove'>@lang('Remove')</button>
        </div>
    </div>
</div>