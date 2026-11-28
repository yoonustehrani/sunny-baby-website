<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>چاپ فاکتور</title>
    @vite(['resources/css/fonts.css'])
    <link rel="stylesheet" href="{{ asset('css/label.min.css') }}">
</head>
<body>
    @php
        $invoiceConfig = get_config('invoice');
    @endphp
    @foreach ($orders as $order)
    <div data-id="factors" class="min-factor page-break" dir="rtl">
        <header class="header-factor">
            <div class="flex-header">

                <!-- نمایش لوگو -->
                <div class="">
                    @if ($order->type == \App\Enums\OrderType::AFFILIATE_ORDER)
                        @if ($order?->user?->business && $order?->user?->business?->logo)
                            <img 
                                style="height: 60px;width: auto;"
                                src="{{ asset($order?->user?->business?->logo->url) }}"
                                alt="logo">
                        @endif
                    @else
                        @isset($invoiceConfig['logo'])
                            <img 
                                style="height: 60px;width: auto;"
                                src="{{ asset('storage/' . $invoiceConfig['logo']) }}"
                                alt="logo">
                        @endisset
                    @endif
                </div>
                <!-- نمایش تاریخ و بارکد -->
                <div class="dates">
                    <span class="factor-number">
                        شماره سفارش : <span>{{ $order->tracking_code ?: $order->getKey() }}</span>
                    </span>
                    <span class="factor-date_times">
                        تاریخ سفارش : <i>{{ jalali($order->updated_at)->format('Y/m/d') }}</i>
                    </span>
                </div>
                @unless ($invoiceMode)
                    <div class="my-barcode">
                        {!! generate_barcode($order->tracking_code ?: strVal($order->getKey())) !!}
                    </div>
                @endunless
            </div>
        </header>
        <main>
            <section class="main-factor">

                <div class="order-seller">
                    <table class="tab-order">
                        <!-- هدر برگه -->
                        <tbody>
                            <tr>
                                <th class="tab-head seller">{{ $invoiceMode ? 'خریدار' : 'گیرنده' }}</th>
                                <th class="tab-head shoper ">{{ $invoiceMode ? 'فروشنده' : 'فرستنده' }}</th>
                            </tr>

                            <tr>
                                <!-- خریدار-->
                                <th class="tab-main seller">
                                    @if ($order->shipment)
                                        @if ($order->shipment->address)
                                            @php
                                                $address = $order->shipment->address;
                                            @endphp
                                            <span class="mleft"><i>نام:</i> {{ $address->fullname }}</span>
                                            <span><i>استان:</i> {{ $address->city->province->name }}</span>
                                            <span><i>شهر:</i> {{ $address->city->name }}</span>
                                            <span><i>کد پستی:</i> {{ $address->zip }}</span>
                                            <span><i>شماره تماس:</i> {{ $address->phone_number }}</span>
                                            <!-- <span><i>ایمیل:</i> </span> -->
                                            <span class="bloked"><i>نشانی:</i> {{ $address->text }}</span>
                                        @endif
                                    @endif
                                </th>
                                <!-- فروشنده -->
                                <th class="tab-main shoper">
                                    @if ($order->type == \App\Enums\OrderType::AFFILIATE_ORDER)
                                        @if ($order?->user?->business && $order?->user?->business?->logo)
                                            <span class="mleft"><i>نام:</i> {{ $order->user->business->brand_name }}</span>
                                            <span><i>تلفن:</i> {{ $order->user->business->support_phone_number }}</span>
                                        @endif
                                        <span><i>استان:</i> خراسان رضوی</span>
                                        <span><i>شهر:</i> مشهد</span>
                                        <span><i>کد پستی:</i>9167911939</span>
                                        <span class="bloked"><i>نشانی:</i> میدان 17 شهریور مجتمع تجاری رضا همکف پلاک 27</span>
                                    @else
                                        @isset($invoiceConfig['address'])
                                            @foreach ($invoiceConfig['address'] as $k => $x)
                                            <span @class(['mleft' => $loop->first, 'bloked' => $loop->last])><strong>{{ $k }}:</strong> {{ $x }}</span>
                                            @endforeach
                                        @endisset
                                        {{-- <span class="mleft"><i>نام:</i> فروشگاه سانی بی بی</span>
                                        <span><i>استان:</i> خراسان رضوی</span>
                                        <span><i>شهر:</i> مشهد</span>
                                        <span><i>کد پستی:</i>9167911939</span>
                                        <span><i>تلفن:</i> 09155528922</span>
                                        <span class="bloked"><i>نشانی:</i> میدان 17 شهریور مجتمع تجاری رضا همکف پلاک 27</span> --}}
                                    @endif
                                </th>
                            </tr>
                        </tbody>
                    </table>
                    <table class="order-dates">
                        <tbody>
                            <tr class="head-dates">
                                <th>ردیف</th>
                                <th>کد کالا</th>
                                @if ($order->type != App\Enums\OrderType::AFFILIATE_ORDER)
                                    <th>نام محصول</th>
                                    <th>مبلغ واحد</th>
                                    <th>تخفیف واحد</th>
                                    <th>تعداد</th>
                                    <th>مبلغ کل</th>
                                @else
                                    <th colspan="3">نام محصول</th>
                                    <th colspan="2">تعداد</th>
                                @endif
                            </tr>
                            @foreach ($order->items as $item)
                                <tr class="head-dates while">
                                    <th width="7%">{{ $loop->index + 1 }}</th>
                                    <th width="12%">{{ $item->product->sku ?: '---' }}</th>
                                    <th class="alin-right " @if ($order->type == App\Enums\OrderType::AFFILIATE_ORDER)
                                        colspan="3"
                                    @endif>
                                        <div class="">
                                            @if ($item->product->parent && ! $item->product->title)
                                                <p style="width: 100%; padding: 0px; margin: 0px;">{{ $item->product->parent->title }}</p>
                                                <p style="width: 100%; padding: 0px; margin: 0px; font-weight: bold;">{{ $item->product->variant_title }}</p>
                                            @else
                                                {{ $item->product->title }}
                                            @endif
                                            {{-- <img
                                                src="https://www.sunnybaby.ir/wp-content/uploads/2025/04/photo_2025-04-16_15-22-56.jpg"
                                                width="30" style="margin-left:10px;"> --}}
                                        </div>
                                    </th>
                                    @if ($order->type != App\Enums\OrderType::AFFILIATE_ORDER)
                                        <th>{{ format_price($item->unit_price) }}</th>
                                        <th>{{ format_price($item->unit_discount) }}</th>
                                        <th>{{ $item->quantity }}</th>
                                        <th>{{ format_price($item->total) }}</th>
                                    @else
                                        <th>{{ $item->quantity }}</th>
                                    @endif
                                </tr>
                            @endforeach
                            @if ($order->type != App\Enums\OrderType::AFFILIATE_ORDER)
                            <tr class="head-dates while">
                                <th colspan="2">یادداشت سفارش</th>
                                <th colspan="5">{{ $order->notes ?: '---' }}</th>
                                {{-- <th colspan="2">روش پرداخت:</th>
                                <th colspan="2">پرداخت امن زرین پال</th> --}}
                            </tr>
                            <tr class="head-dates grye">
                                <th colspan="3">مجموع:</th>
                                <th colspan="4">{{ format_price($order->subtotal) }}</th>
                            </tr>
                            <tr class="head-dates grye">
                                <th colspan="3">هزینه ارسال:</th>
                                @if ($order->shipping_total)
                                    <th colspan="2">{{ format_price($order->shipping_total) }}</th>
                                @else
                                    <th colspan="2">{{ $order->shipment->pay_type->getLabel() }}</th>
                                @endif
                                <th colspan="2">{{ $order->shipment->getMethod()?->getName() }}</th>
                            </tr>
                            <tr class="head-dates grye">
                                <th colspan="3">تخفیف فاکتور:</th>
                                <th colspan="4">{{ format_price($order->total_discount) }}</th>
                            </tr>
                            <tr class="head-dates grye">
                                <th colspan="3">قابل پرداخت:</th>
                                <th colspan="4">{{ format_price($order->total) }}</th>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                    <div class="factor-note">{{ $invoiceConfig['footnote'] ?? '' }}</div>
                    <!-- مهر و امضای فروشگاه و فروشنده -->
                </div>
            </section>
        </main>
    </div>
    @endforeach
</body>
</html>