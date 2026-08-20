<tr class="tf-cart-item file-delete">
    <td class="tf-cart-item_product">
        @php
            $item = $product->parent_id ? $product->parent : $product;
            $image = $product->cover_images->count() > 0 ? $product->cover_images->first() : $product->cover_image;
            if(!$image && $product->parent_id) {
                $image = $item->cover_images->first();
            }
        @endphp
        <a href="{{ $url }}" class="img-box tw:ml-3">
            @if($image?->file)
                <img class="lazyload" data-src="{{ asset($image->file->url) }}" src="{{ asset($image->file->thumbnail_url) }}" alt="">
            @endif
        </a>
        <div class="cart-info">
            <a href="{{ $url }}" class="cart-title link">{{ $title }}</a>
            <button type="button" wire:click='update(0)' class="remove-cart link">@lang('Remove')</button>
        </div>
    </td>
    <td class="tf-cart-item_price" cart-data-title="@lang('Price')">
        <div class="tw:flex tw:flex-col tw:gap-2 tw:items-center">
            @if ($product->is_discounted)
                <div class="tw:text-gray-400 tw:line-through">{{ format_price($product->price) }}</div>
                <div class="cart-price">{{ format_price($product->discounted_price) }}</div>
            @else
                <div class="cart-price">{{ format_price($product->price) }}</div>
            @endif
        </div>
    </td>
    <td class="tf-cart-item_quantity" cart-data-title="@lang('Quantity')">
        <div class="cart-quantity">
            <div class="wg-quantity">
                <button type="button" wire:click='update({{ $quantity - 1 }})' class="btn-quantity minus-btn">
                    <svg class="d-inline-block" width="9" height="1" viewBox="0 0 9 1" fill="currentColor"><path d="M9 1H5.14286H3.85714H0V1.50201e-05H3.85714L5.14286 0L9 1.50201e-05V1Z"></path></svg>
                </button>
                <input type="text" name="number" wire:model.live.blur='count'>
                <button type="button" wire:click='update({{ $quantity + 1 }})' class="btn-quantity plus-btn">
                    <svg class="d-inline-block" width="9" height="9" viewBox="0 0 9 9" fill="currentColor"><path d="M9 5.14286H5.14286V9H3.85714V5.14286H0V3.85714H3.85714V0H5.14286V3.85714H9V5.14286Z"></path></svg>
                </button>
            </div>
        </div>
    </td>
    <td class="tf-cart-item_total" cart-data-title="@lang('Total')">
        @if ($product->is_discounted)
            <div class="cart-total">{{ format_price($product->discounted_price * $quantity) }}</div>
        @else
            <div class="cart-total">{{ format_price($product->price * $quantity) }}</div>
        @endif
    </td>
</tr>