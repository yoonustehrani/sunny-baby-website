<div class="tw:relative tw:flex tw:justify-between tw:items-center tw:bg-white tw:shadow-sm tw:p-2 tw:border tw:border-black/10 tw:rounded-md">
    <div class="tw:flex tw:flex-col">
        <span>{{ $discount->name }}</span>
        @if ($discount->code)
            <span class="tw:italic tw:text-xs">{{ $discount->code }}</span>
        @endif
    </div>
    <p class="tw:flex tw:flex-col tw:items-end">
        <span class="tw:font-bold">{{ $discount->value_label }} تخفیف  &check;</span>
        @if ($discount->max_discount_amount)
            <span class="tw:text-xs">تا سقف {{ format_price($discount->max_discount_amount) }}</span>
        @endif
    </p>
    <p class="tw:absolute tw:-bottom-3 tw:w-full tw:flex tw:justify-center"><button wire:click='removeDiscount({{ $discount->id }})' type="button" class="tw:text-red-600 tw:bg-red-100 tw:text-sm tw:px-2 tw:rounded-lg">حذف &cross;</button></p>
</div>