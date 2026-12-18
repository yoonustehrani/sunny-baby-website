<div class="space-y-5 sm:space-y-6">
    @include('affiliate.checkout.user-addresses-list')
    @include('affiliate.checkout.new-address-form')

    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
        <div class="px-5 py-4 sm:px-6 sm:py-5 flex items-center justify-between">
            <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                @lang('Billing details')
            </h3>
        </div>
        <div
            class="gap-y-6 gap-x-3 grid grid-cols-1 md:grid-cols-2 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    انتخاب شیوه ارسال محصول <span class="text-red-500">*</span>
                </label>
                <div x-data="{ isOptionSelected: false }" class="relative z-20 bg-transparent">
                    <select @disabled(is_null($form->getAddressForShipment())) wire:model.live.debounce.300ms='form.carrier_class'
                        class="dark:bg-dark-900 disabled:text-gray-200 disabled:dark:text-gray-700 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                        :class="isOptionSelected & amp; & amp;
                        'text-gray-800 dark:text-white/90'"
                        @change="isOptionSelected = true">
                        <option value="" disabled class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">
                            انتخاب کنید
                        </option>
                        @if ($active_carriers)
                            @foreach ($active_carriers as $carrierClass => $carrier)
                                <option value='{{ $carrierClass }}'"
                                    class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">
                                    {{ $carrier->getName() }} - {{ $carrier->getPriceLabel() }}
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <span
                        class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-500 dark:text-gray-400">
                        <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20"
                            fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke=""
                                stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </span>
                </div>
                <x-error name="form.carrier_class" />
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    انتخاب درگاه پرداخت <span class="text-red-500">*</span>
                </label>
                <div x-data="{ isOptionSelected: false }" class="relative z-20 bg-transparent">
                    <select wire:model.live.debounce.300ms='form.payment_gateway'
                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full appearance-none rounded-lg border border-gray-300 bg-transparent bg-none px-4 py-2.5 pr-11 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"
                        {{-- :class="isOptionSelected &amp;&amp; 'text-gray-800 dark:text-white/90'" @change="isOptionSelected = true" --}}>
                        <option value="" disabled class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">
                            انتخاب کنید
                        </option>
                        @foreach (get_payment_gateways() as $gateway)
                            <option value="{{ $gateway::class }}"
                                class="text-gray-700 dark:bg-gray-900 dark:text-gray-400">
                                {{ $gateway->getName() }}
                            </option>
                        @endforeach
                    </select>
                    <span
                        class="pointer-events-none absolute top-1/2 right-4 z-30 -translate-y-1/2 text-gray-700 dark:text-gray-400">
                        <svg class="stroke-current" width="20" height="20" viewBox="0 0 20 20"
                            fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="" stroke-width="1.5"
                                stroke-linecap="round" stroke-linejoin="round"></path>
                        </svg>
                    </span>
                </div>
                <x-error name="form.payment_gateway" />
            </div>
        </div>
        <div class="p-5 border-t border-gray-100 dark:border-gray-800 sm:p-6">
            <div class="lg:max-w-1/2">
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    کد تخفیف
                </label>
                <x-error name="discount_code" />
                <form wire:submit='applyDiscountCode' id="discount-form">
                    <div class="flex">
                        <input type="text" wire:model='discount_code' required
                        class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-r-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
                        <button type="submit" form="discount-form" class="py-2 px-4 border text-gray-600 bg-gray-500/10 dark:text-gray-200 dark:bg-gray-900 border-gray-300 rounded-l-lg dark:border-gray-700">@lang('Apply')</button>
                    </div>
                </form>
                @foreach ($form->discounts as $discount)
                    <div class="relative flex justify-between items-center bg-white dark:bg-gray-800 dark:text-gray-300 shadow-sm p-2 border border-black/10 rounded-md">
                        <div class="flex flex-col">
                            <span>{{ $discount->name }}</span>
                            @if ($discount->code)
                                <span class="italic text-xs">{{ $discount->code }}</span>
                            @endif
                        </div>
                        <p class="flex flex-col items-end">
                            <span class="font-bold">{{ $discount->value_label }} تخفیف  &check;</span>
                            @if ($discount->max_discount_amount)
                                <span class="text-xs">تا سقف {{ format_price($discount->max_discount_amount) }}</span>
                            @endif
                        </p>
                        <p class="absolute -bottom-3 w-full flex justify-center"><button wire:click='removeDiscount({{ $discount->id }})' type="button" class="text-red-600 bg-red-100 dark:bg-red-700 dark:text-red-100 text-sm px-2 rounded-lg">حذف &cross;</button></p>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="p-5 border-t border-gray-100 dark:border-gray-800 sm:p-6">
            <div
                class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                <div class="max-w-full overflow-x-auto">
                    <table class="min-w-full">
                        <!-- table header start -->
                        <thead>
                            <tr class="border-b border-gray-100 bg-gray-200 dark:border-gray-800 dark:bg-gray-900">
                                <th class="px-5 py-3 sm:px-6">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            @lang('Row')
                                        </p>
                                    </div>
                                </th>
                                <th class="px-5 py-3 sm:px-6">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            @lang('Product')
                                        </p>
                                    </div>
                                </th>
                                <th class="px-5 py-3 sm:px-6">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            @lang('Unit price')
                                        </p>
                                    </div>
                                </th>
                                <th class="px-5 py-3 sm:px-6">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            @lang('Quantity')
                                        </p>
                                    </div>
                                </th>
                                <th class="px-5 py-3 sm:px-6">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            @lang('Total')
                                        </p>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <!-- table header end -->
                        <!-- table body start -->
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach (affiliate_cart()->all() as $item)
                                <tr class="text-gray-800 dark:text-white/90">
                                    <th class="px-5 py-4 sm:px-6 text-right">
                                        <span>{{ $loop->index + 1 }}</span>
                                    </th>
                                    <td class="px-5 py-4 sm:px-6">
                                        <div class="flex items-center">
                                            <p class="text-gray-500 text-theme-sm dark:text-gray-400">
                                                <span class="block font-medium text-theme-sm">
                                                    {{ $item->product->title ?: $item->product->variant_title }}
                                                </span>
                                            </p>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <span>{{ format_price($item->product->affiliate_price) }}</span>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <span>{{ $item->quantity }}</span>
                                    </td>
                                    <td class="px-5 py-4 sm:px-6">
                                        <span>{{ format_price($item->product->affiliate_price * $item->quantity) }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if ($addresses->count() > 0)
                        {{ $addresses->links('affiliate.pagination') }}
                    @endif
                </div>
            </div>
        </div>
        <div class="p-5 border-t border-gray-100 dark:border-gray-800 dark:text-gray-200 sm:p-6">
            <div class="flex flex-col gap-3 font-bold text-xl">
                <p class="">مجموع سبد : {{ format_price($cart_total) }}</p>
                @if ($form->carrier_class)
                    <p>هزینه ارسال:
                        {{ $current_carrier->getPriceLabel() }}
                    </p>
                @endif
                <p>مجموع تخفیف: {{ format_price($total_discount) }}</p>
                <p>قابل پرداخت: {{ format_price($total) }}</p>
            </div>
        </div>
        <div wire:click='submit'
            class="p-5 border-t border-gray-100 dark:border-gray-800 dark:text-gray-200 sm:p-6 flex flex-col gap-3 items-center justify-center">
            @if ($errors->any())
                @php
                    $messages = $errors->all();
                    $first = $messages[0] ?? null;
                    $extraCount = count($messages) - 1;
                    $summary = $first
                        ? ($extraCount > 0
                            ? "$first " . __('and :number more errors', ['number' => $extraCount]) . '.'
                            : $first)
                        : null;
                @endphp
                <p class="text-red-500 pb-4 font-bold">{{ $summary }}</p>
            @endif
            <button type="button"
                class="py-2 px-4 text-blue-600 bg-blue-500/10 dark:text-blue-500 dark:bg-blue-900/30 rounded-md">{{ 'نهایی‌سازی سفارش' }}</button>
        </div>
    </div>
</div>
