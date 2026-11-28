<div class="my-account-content account-order tw:p-0!">
    <div class="tw:bg-white tw:border-1 tw:border-black/10 tw:shadow-md tw:rounded-md tw:p-4 tw:mb-12 tw:text-base tw:lg:text-lg">
        <div class="tw:flex tw:items-center tw:justify-between tw:gap-3 tw:mb-6">
            <h4 class="tw:text-2xl tw:font-bold">اطلاعات سفارش</h4>
            <a class="tw:disabled:bg-gray-300 tw:disabled:bg-gray-200 tw:disabled:border-0 tf-btn btn-fill animate-hover-btn radius-3 tw:w-fit justify-content-center" target="_blank" href="{{ route('label.single', ['order' => $order->getKey(), 'invoice' => true]) }}">دریافت فاکتور</a>
        </div>
        <div class="tw:grid tw:gap-y-1 tw:grid-cols-2 tw:lg:grid-cols-4 tw:text-center">
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">شناسه پیگیری</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ $order->tracking_code }}</p>
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">وضعیت فعلی</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ $order->status->getTitleFa() }}</p>
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">تاریخ ثبت</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ jalali($order->created_at)->format('Y/m/d') }} [{{ $order->created_at->format('H:i') }}]</p>
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">آخرین تغییر</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ jalali($order->updated_at)->format('Y/m/d') }} [{{ $order->updated_at->format('H:i') }}]</p>
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">تعداد اقلام</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ $order->items->count() }}</p>
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">مجموع وزن</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ number_format($order->total_weight) }} گرم</p>
            <p class="tw:col-span-full tw:lg:col-span-1 tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">یادداشت</p>
            <p class="tw:col-span-full tw:lg:col-span-3 tw:text-right tw:bg-gray-200 tw:p-1">{{ $order->notes }}</p>
        </div>
        <hr>
        <h4 class="tw:text-2xl tw:font-bold tw:my-6">صورتحساب</h4>
        <div class="tw:grid tw:gap-y-1 tw:grid-cols-2 tw:text-center">
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">مجموع سبدخرید</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ format_price($order->subtotal) }}</p>
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">هزینه ارسال</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ $order->shipment?->carrier_class && $order->shipment->cost ? format_price($order->shipping_total) : 'تعیین نشده' }}</p>
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">تخفیف</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ format_price($order->total_discount) }}</p>
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">مجموع</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ format_price($order->total) }}</p>
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">پرداخت شده</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ format_price($order->total_paid) }}</p>
            <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">باقی مانده</p>
            <p class="tw:bg-gray-200 tw:p-1">{{ format_price($order->total - $order->total_paid) }}</p>
        </div>
        @if ($order->shipment?->address)
            <hr>
            <h4 class="tw:text-2xl tw:font-bold tw:my-6">آدرس ارسال</h4>
            <div class="tw:grid tw:gap-y-1 tw:grid-cols-2 tw:lg:grid-cols-4 tw:text-center">
                <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">گیرنده</p>
                <p class="tw:bg-gray-200 tw:p-1">{{ $order->shipment->address->fullname }}</p>
                <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">شماره تلفن</p>
                <p class="tw:bg-gray-200 tw:p-1">{{ $order->shipment->address->phone_number }}</p>
                <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">استان - شهر</p>
                <p class="tw:bg-gray-200 tw:p-1">{{ $order->shipment->address->city->province->name }} - {{ $order->shipment->address->city->name }}</p>
                <p class="tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">کد پستی</p>
                <p class="tw:bg-gray-200 tw:p-1">{{ $order->shipment->address->zip }}</p>
                <p class="tw:col-span-full tw:lg:col-span-1 tw:font-bold tw:bg-gray-300 tw:p-1 tw:mr-1">آدرس</p>
                <p class="tw:col-span-full tw:lg:col-span-3 tw:bg-gray-200 tw:p-1">{{ $order->shipment->address->text }}</p>
            </div>
        @endif
    </div>
    {{-- Order Items --}}
    <h4 class="tw:text-xl tw:font-bold tw:mb-3">اقلام سفارش</h4>
    @foreach ($order->items->groupBy('created_at') as $date => $items)
        <div class="tw:mb-4">
            <table class="tw:min-w-full!">
                <thead>
                    <tr>
                        <th class="tw:text-center tw:font-bold" colspan="7">تاریخ {{ jalali($items->first()->created_at)->format('Y/m/d') }} ساعت {{ $items->first()->created_at->format('H:i') }}</th>
                    </tr>
                    <tr class="tw:hidden tw:md:table-row">
                        <th class="fw-6">@lang('Row')</th>
                        <th class="fw-6">@lang('Title')</th>
                        <th class="fw-6">@lang('Unit price')</th>
                        <th class="fw-6">@lang('Unit discount')</th>
                        <th class="fw-6">@lang('Quantity')</th>
                        <th class="fw-6">@lang('Total')</th>
                        <th class="fw-6">وضعیت تسویه</th>
                        {{-- <th class="fw-6"></th> --}}
                    </tr>
                </thead>
                <tbody class="tw:border-none">
                    @foreach ($items as $item)
                        <tr class="tw:grid tw:md:table-row tw:grid-cols-2 tw:border tw:border-gray-200 tw:p-2 tw:rounded-md tw:mb-2">
                            <th class="tw:p-2 tw:col-span-full tw:order-1 tw:flex tw:items-center tw:flex-row tw:md:flex-row-reverse tw:justify-between">
                                <p><span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Row'):</span> {{ $loop->index + 1 }}</p>
                                @php
                                    $image = getProductCoverImage($item->product);
                                @endphp
                                @if ($image)
                                    <img class="tw:size-12" src="{{ $image->url }}" alt="تصویر">
                                @endif
                            </th>
                            <td class="tw:col-span-full tw:p-2 tw:order-2">
                                <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Title'):</span>
                                <a class="link" href="{{ route('products.show', ['slug' => $item->product->slug ?: $item->product->parent->slug ]) }}">
                                    {{ $item->product->title }}
                                    {{-- TODO: link icon --}}
                                </a>
                            </td>
                            <td class="tw:p-2 tw:order-4">
                                <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Unit price'):</span>
                                {{ format_price($item->unit_price) }}
                            </td>
                            <td class="tw:p-2 tw:order-5">
                                <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Unit discount'):</span>
                                {{ format_price($item->unit_discount) }}
                            </td>
                            <td class="tw:p-2 tw:order-3">
                                <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Quantity'):</span>
                                {{ $item->quantity }}
                            </td>
                            <td class="tw:p-2 tw:order-6 tw:col-span-full tw:text-center">
                                <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Total'):</span>
                                {{ format_price($item->total) }}
                            </td>
                            <td class="tw:col-span-full tw:text-center tw:order-7">
                                <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Status'):</span>
                                {{ $item->is_paid_for ? 'تسویه شده' : 'تسویه نشده' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tbody>
                    @if ($order->isPayable() && $order->remained_total)
                        <tr>
                            <td colspan="7">
                                <div class="tw:flex tw:md:grid tw:grid-cols-2 tw:gap-2">
                                    <a href="{{ route('orders.pay', ['order' => $order->getKey()]) }}" class="tw:bg-black tw:grow tw:border tw:text-white tw:text-center tw:align-middle tw:p-3 tw:rounded-md">پرداخت {{ format_price($order->remained_total) }}</a>
                                    <button x-on:click='confirmed($wire.cancel)' type="button" class="tw:border tw:text-center tw:align-middle tw:p-3 tw:rounded-md">لغو</button>
                                </div>
                            </td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    @endforeach
    {{-- Transactions --}}
    {{-- <h4 class="tw:text-xl tw:font-bold tw:mt-12 tw:mb-3">تراکنش های سفارش</h4>
    <div>
        <table class="tw:min-w-full!">
            <thead>
                <tr class="tw:hidden tw:md:table-row">
                    <th class="fw-6">@lang('Row')</th>
                    <th class="fw-6">@lang('Amount')</th>
                    <th class="fw-6">@lang('Status')</th>
                    <th class="fw-6">تاریخ ایجاد</th>
                    <th class="fw-6">تاریخ پرداخت</th>
                    <th class="fw-6">روش پرداخت</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->transactions as $trx)
                    <tr class="tw:grid tw:md:table-row tw:grid-cols-2 tw:border tw:border-gray-200 tw:p-2 tw:rounded-md">
                        <th class="tw:p-2">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Row'):</span>
                            {{ $loop->index + 1 }}
                        </th>
                        <td class="tw:p-2 tw:col-span-full">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Amount'):</span>
                            {{ format_price($trx->amount) }}
                        </td>
                        <td class="tw:p-2 tw:col-span-full">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Status'):</span>
                            {{ $trx->status->getTitleFa() }}
                        </td>
                        <td class="tw:p-2">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">تاریخ ایجاد:</span>
                            <span class="tw:bg-gray-200 tw:px-2 tw:rounded-md">{{ jalali($trx->created_at)->format('Y/m/d') }}</span>
                            <span class="tw:bg-gray-200 tw:px-2 tw:rounded-md">{{ $trx->created_at->format('H:i') }}</span>
                        </td>
                        <td class="tw:p-2">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">تاریخ پرداخت:</span>
                            @if ($trx->paid_at)
                                <span class="tw:bg-gray-200 tw:px-2 tw:rounded-md">{{ jalali($trx->paid_at)->format('Y/m/d') }}</span>
                                <span class="tw:bg-gray-200 tw:px-2 tw:rounded-md">{{ $trx->paid_at->format('H:i') }}</span>
                            @else
                                <span class="tw:bg-red-100 tw:text-red-500 tw:px-2 tw:rounded-md">پرداخت نشده</span>
                            @endif
                        </td>
                        <td class="tw:p-2">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">روش پرداخت:</span>
                            {{ $trx->getGateway()->getName() }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div> --}}
</div>