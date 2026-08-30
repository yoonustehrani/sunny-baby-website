<div class="my-account-content account-order">
    <div class="tw:bg-white tw:border-1 tw:border-black/10 tw:shadow-md tw:rounded-md tw:p-4 tw:mb-12 tw:text-base tw:lg:text-lg">
        <h4 class="tw:text-2xl tw:font-bold tw:mb-6">اطلاعات سفارش</h4>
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
        <div class="tw:overflow-x-auto tw:mb-4">
            <table>
                <thead>
                    <tr>
                        <th class="tw:text-center" colspan="7">تاریخ {{ jalali($items->first()->created_at)->format('Y/m/d') }} ساعت {{ $items->first()->created_at->format('H:i') }}</th>
                    </tr>
                    <tr>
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
                <tbody>
                    @foreach ($items as $item)
                        <tr class="tf-order-item">
                            <th>{{ $loop->index + 1 }}</th>
                            <td>
                                <a class="link" href="{{ route('products.show', ['slug' => $item->product->slug ?: $item->product->parent->slug ]) }}">
                                    {{ $item->product->title }}
                                    {{-- TODO: link icon --}}
                                </a>
                            </td>
                            <td>
                                {{ format_price($item->unit_price) }}
                            </td>
                            <td>
                                {{ format_price($item->unit_discount) }}
                            </td>
                            <td>
                                {{ $item->quantity }}
                            </td>
                            <td>
                                {{ format_price($item->total) }}
                            </td>
                            <td>{{ $item->is_paid_for ? 'تسویه شده' : 'تسویه نشده' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
    {{-- Transactions --}}
    <h4 class="tw:text-xl tw:font-bold tw:mt-12 tw:mb-3">تراکنش های سفارش</h4>
    <div class="tw:overflow-x-auto">
        <table>
            <thead>
                <tr>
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
                    <tr class="tf-order-item">
                        <th>{{ $loop->index + 1 }}</th>
                        <td>
                            {{ format_price($trx->amount) }}
                        </td>
                        <td>
                            {{ $trx->status->getTitleFa() }}
                        </td>
                        <td>
                            <span class="tw:bg-gray-200 tw:px-2 tw:rounded-md">{{ jalali($trx->created_at)->format('Y/m/d') }}</span>
                            <span class="tw:bg-gray-200 tw:px-2 tw:rounded-md">{{ $trx->created_at->format('H:i') }}</span>
                        </td>
                        <td>
                            @if ($trx->paid_at)
                                <span class="tw:bg-gray-200 tw:px-2 tw:rounded-md">{{ jalali($trx->paid_at)->format('Y/m/d') }}</span>
                                <span class="tw:bg-gray-200 tw:px-2 tw:rounded-md">{{ $trx->paid_at->format('H:i') }}</span>
                            @else
                                <span class="tw:bg-red-100 tw:text-red-500 tw:px-2 tw:rounded-md">پرداخت نشده</span>
                            @endif
                        </td>
                        <td>
                            {{ $trx->getGateway()->getName() }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>