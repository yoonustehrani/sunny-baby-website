<tr class="tw:grid tw:grid-cols-1 tw:md:table-row tw:border-gray-200 tw:border tw:md:border-0 tw:md:border-b tw:rounded-lg tw:mb-4 tw:md:mb-0">
    @php
        $item = $product->parent_id ? $product->parent : $product;
        $image = $product->cover_images->count() > 0 ? $product->cover_images->first() : $product->cover_image;
        if(!$image && $product->parent_id) {
            $image = $item->cover_images->first();
        }
    @endphp
    <td class="tw:block tw:md:table-cell tw:p-2 tw:md:p-3">
        <div class="tw:flex tw:justify-between tw:md:justify-start tw:flex-row-reverse tw:md:flex-row tw:md:items-center tw:gap-3">
            <div href="{{ $url }}" class="tw:size-12 tw:md:size-16 tw:rounded-md tw:overflow-hidden">
                @if($image?->file)
                    <img class="lazyload tw:size-full!" data-src="{{ asset($image->file->url) }}" src="{{ asset($image->file->thumbnail_url) }}" alt="">
                @endif
            </div>
            <div class="cart-info">
                <a href="{{ $url }}" class="cart-title link tw:font-bold">{{ $title }}</a>
                @if ($product->is_discounted)
                    <div class="tw:text-gray-400 tw:line-through"><span>قیمت کالا: </span>{{ format_price($product->price) }}</div>
                    <div><span>با کسر تخفیف: </span>{{ format_price($product->discounted_price) }}</div>
                @else
                    <div class="tw:text-gray-700 tw:text-sm tw:block tw:md:hidden">{{ format_price($product->price) }}</div>
                @endif
            </div>
        </div>
    </td>
    <td class="tw:align-middle tw:md:table-cell tw:p-2 tw:md:p-3" cart-data-title="@lang('Quantity')">
        <div class="tw:flex tw:text-sm tw:flex-row-reverse tw:gap-4 tw:justify-between tw:md:justify-end">
            <button type="button" wire:click='update(0)' class="tw:bg-red-200 tw:text-red-800 tw:px-3 tw:rounded-md">@lang('Remove')</button>
            <div>
                <div class="tw:flex tw:h-8 tw:max-w-32">
                    <button type="button" wire:click='update({{ $quantity - 1 }})' class="tw:bg-gray-200 tw:border-0 tw:px-3 tw:rounded-r-md">
                        <svg class="d-inline-block" width="9" height="1" viewBox="0 0 9 1" fill="currentColor"><path d="M9 1H5.14286H3.85714H0V1.50201e-05H3.85714L5.14286 0L9 1.50201e-05V1Z"></path></svg>
                    </button>
                    <input type="text" name="number" wire:model.live.blur='count' class="tw:bg-gray-200 tw:outlinbe-none tw:rounded-none tw:text-center tw:w-12 tw:text-gray-800 tw:border-0 tw:px-3">
                    <button type="button" wire:click='update({{ $quantity + 1 }})' class="tw:bg-gray-200 tw:border-0 tw:px-3 tw:rounded-l-md">
                        <svg class="d-inline-block" width="9" height="9" viewBox="0 0 9 9" fill="currentColor"><path d="M9 5.14286H5.14286V9H3.85714V5.14286H0V3.85714H3.85714V0H5.14286V3.85714H9V5.14286Z"></path></svg>
                    </button>
                </div>
            </div>
        </div>
    </td>
    <td class="tw:block tw:align-middle tw:md:table-cell tw:p-2 tw:md:p-3" cart-data-title="@lang('Price')">
        <div class="tw:flex tw:flex-col tw:gap-2 tw:items-center tw:md:items-start">
            @if ($product->is_discounted)
                <div class="tw:text-gray-400 tw:line-through"><span>قیمت کالا: </span>{{ format_price($product->price) }}</div>
                <div><span>با کسر تخفیف: </span>{{ format_price($product->discounted_price) }}</div>
            @endif
            @if ($product->is_discounted)
                <div class="tw:text-sm"><span>مجموع: </span>{{ format_price($product->discounted_price * $quantity) }}</div>
            @else
                <div class="tw:text-sm"><span>مجموع: </span>{{ format_price($product->price * $quantity) }}</div>
            @endif
        </div>
    </td>
</tr>