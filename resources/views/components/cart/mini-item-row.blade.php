<div class="tf-mini-cart-item">
    @php
        $product = $item->product;
        $image = $item->getImage();
    @endphp
    <div class="tw:size-20 tw:overflow-hidden">
        <a href="{{ $item->url }}">
            @if($image?->file)
                <img class="lazyload tw:w-full tw:aspect-square!"
                data-src="{{ asset($image->file->url) }}"
                src="{{ asset($image->file->thumbnail_url) }}"
                alt="{{ $image->alt }}"
                title="{{ $image->title }}"
                >
            @endif
        </a>
    </div>
    <div class="tf-mini-cart-info">
        <a class="title link" href="{{ $item->url }}">{{ $item->title }}</a>
        @if ($product->is_discounted)
            <div class="tw:text-gray-400 tw:line-through fw-6">{{ format_price($product->price) }}</div>
            <div class="price fw-6">{{ format_price($product->discounted_price) }}</div>
        @else
            <div class="price fw-6">{{ format_price($product->price) }}</div>
        @endif
        <div class="price fw-6 tw:pt-2"><span>مجموع:</span> {{ $product->is_discounted ? format_price($product->discounted_price * $item->quantity) : format_price($product->price * $item->quantity) }}</div>
        <div class="tf-mini-cart-btns">
            <div class="wg-quantity small">
                <button type="button" class="btn-quantity minus-btn" wire:click="decrement({{ $product->id }})" wire:loading.attr="disabled">-</button>
                <input type="text" name="number" value="{{ $item->quantity }}">
                <button type="button" class="btn-quantity plus-btn" wire:click="increment({{ $product->id }})" wire:loading.attr="disabled">+</button>
            </div>
            <button class="tf-mini-cart-remove" wire:click="removeItem({{ $product->id }})" wire:loading.attr="disabled">@lang('Remove')</button>
        </div>
    </div>
</div>