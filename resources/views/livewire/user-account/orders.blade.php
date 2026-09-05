<div class="my-account-content account-order tw:p-0!">
    <div class="wrap-account-order">
        <table class="tw:min-w-full!">
            <thead>
                <tr class="tw:hidden tw:md:table-row">
                    <th class="fw-6 tw:p-2">@lang('Row')</th>
                    <th class="fw-6 tw:p-2">شناسه پیگیری</th>
                    <th class="fw-6 tw:p-2">@lang('Creation Date')</th>
                    <th class="fw-6 tw:p-2">@lang('Status')</th>
                    <th class="fw-6 tw:p-2">@lang('Total')</th>    
                    <th class="fw-6 tw:p-2"></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr class="tw:grid tw:md:table-row tw:grid-cols-2 tw:border tw:border-gray-200 tw:p-2 tw:rounded-md tw:gap-2">
                        {{-- tf-order-item  --}}
                        <th class="tw:block tw:md:table-cell tw:p-2">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Row'):</span>
                            {{ $loop->index + 1 }}
                        </th>
                        <td class="tw:block tw:md:table-cell tw:p-2">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">شناسه پیگیری:</span>
                            {{ $order->tracking_code }}
                        </td>
                        <td class="tw:block tw:md:table-cell tw:p-2">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Creation Date'):</span>
                            {{ jalali($order->created_at)->format('Y/m/d H:i') }}
                        </td>
                        <td class="tw:block tw:md:table-cell tw:p-2">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Status'):</span>
                            {{ $order->status->getTitleFa() }}
                        </td>
                        <td class="tw:block tw:col-span-full tw:md:table-cell tw:p-2">
                            <span class="tw:font-bold tw:ml-2 tw:md:hidden">@lang('Total'):</span>
                            @lang(":amount for :number items", ['amount' => format_price($order->total), 'number' => $order->items_count])
                        </td>
                        <td class="tw:block tw:col-span-full tw:md:table-cell tw:p-2">
                            <div class="tw:flex tw:justify-center tw:gap-2">
                                @if ($order->status == \App\Enums\OrderStatus::PENDING)
                                    <a href="{{ route('orders.pay', ['order' => $order->getKey()]) }}" class="tf-btn tw:h-fit btn-fill animate-hover-btn tw:rounded-md justify-content-center">
                                        <span>پرداخت</span>
                                    </a>
                                    <br>
                                    <br>
                                @endif
                                <a href="{{ route('user-account.orders.show', ['orderId' => $order->getKey()]) }}"
                                    class="tf-btn tw:h-fit btn-fill animate-hover-btn tw:rounded-md justify-content-center">
                                    <span>@lang('View')</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>