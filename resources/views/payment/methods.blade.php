<x-layouts.main title="انتخاب شیوه پرداخت">
    <x-header />
    <div class="tf-page-title">
        <div class="container-full">
            <div class="heading text-center">انتخاب شیوه پرداخت</div>
        </div>
    </div>
    <!-- page-cart -->
    <section class="flat-spacing-11">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <div class="tw:grid tw:grid-cols-1 tw:gap-8 tw:mb-6">
                        <div class="tw:flex tw:items-center tw:justify-between tw:text-2xl">
                            <p>پرداخت برای <a class="tw:text-amber-600 tw:underline-offset-8 tw:underline" href="{{ route('user-account.orders.show', ['orderId' => $order->getKey()]) }}">سفارش {{ $order->tracking_code }}</a></p>
                            <p>مبلغ: {{ format_price($order->total - $order->total_paid) }}</p>
                        </div>
                        <p class="tw:text-center tw:text-lg tw:font-bold">شیوه پرداخت را انتخاب کنید:</p>
                        @foreach ($gateways as $key => $gateway)
                            <a href="{{ route('orders.pay', ['order' => $order->getKey(), 'gateway' => array_last(explode('\\', $key))]) }}" class="tw:flex tw:items-center tw:justify-between tw:border tw:p-2 tw:rounded-md tw:border-black/20">
                                <div class="tw:flex tw:flex-col tw:gap-2">
                                    <div class="tw:flex tw:gap-2 tw:items-center">
                                        <p class="tw:text-lg tw:font-bold">
                                            <span>{{ $gateway->getName() }}</span>
                                        </p>
                                    </div>
                                    @if ($gateway->getDescription())
                                        <p class="tw:text-sm tw:font-normal tw:w-full tw:text-gray-500">{{ $gateway->getDescription() }}</p>
                                    @endif
                                </div>
                                @if ($gateway->getLogoUrl())
                                    <img src="{{ asset($gateway->getLogoUrl()) }}" class="tw:h-8 tw:w-auto">
                                @endif
                            </a>
                        @endforeach
                    </div>
                    {{-- <h5 class="fw-5 mb_20">شیوه پرداخت را انتخاب کنید</h5> --}}
                    {{-- <div class="tf-page-cart-checkout">
                        <div class="d-flex align-items-center justify-content-between mb_15">
                            <div class="fs-18">تاریخ و زمان پرداخت</div>
                            <p class="tw:flex tw:flex-row-reverse tw:gap-2">
                                <span class="tw:bg-gray-300 tw:px-2 tw:rounded-md">{{ jalali($transaction->paid_at) }}</span>
                                <span class="tw:bg-gray-300 tw:px-2 tw:rounded-md">{{ $transaction->paid_at->format('H:i:s') }}</span>
                            </p>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mb_15">
                            <div class="fs-18">روش پرداختی</div>
                            <div class="tw:flex tw:items-center tw:flex-row-reverse tw:gap-2">
                                @if ($gateway->getLogoUrl())
                                    <img class="tw:h-5" src="{{ asset($gateway->getLogoUrl()) }}" alt="">
                                @endif
                                <p class="tw:bg-gray-300 tw:px-2 tw:rounded-md">{{ $gateway->getName() }}</p>
                            </div>
                        </div>
                        @if ($transaction->payable instanceof \App\Models\Order)
                        <div class="d-flex align-items-center justify-content-between mb_15">
                            <div class="fs-18">شناسه پیگیری سفارش</div>
                            <p>{{ $transaction->payable->tracking_code }}</p>
                        </div>
                        @endif
                        @if ($gateway->getCardPan())
                        <div class="d-flex align-items-center justify-content-between mb_15">
                            <div class="fs-18">شماره کارت</div>
                            <p>{{ $gateway->getCardPan() }}</p>
                        </div>
                        @endif
                        @if ($gateway->getBankReference())
                        <div class="d-flex align-items-center justify-content-between mb_15">
                            <div class="fs-18">شناسه پرداخت شاپرک</div>
                            <p>{{ $gateway->getBankReference() }}</p>
                        </div>
                        @endif
                        <div class="d-flex align-items-center justify-content-between mb_15">
                            <div class="fs-18">شماره تلفن</div>
                            <p>{{ $transaction->user->phone_number }}</p>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mb_24">
                            <div class="fs-22 fw-6">مبلغ</div>
                            <span class="total-value">{{ format_price($transaction->amount) }}</span>
                        </div>
                        <div class="d-flex gap-10">
                            @php
                                $is_affiliate = auth()->user() && auth()->user()->isAffiliate();
                            @endphp
                            <a href="{{ route($is_affiliate ? 'affiliate.orders.create' : 'pages.shop') }}"
                                class="tf-btn w-100 btn-outline animate-hover-btn rounded-0 justify-content-center">
                                <span>برو به فروشگاه</span>
                            </a>
                            <a href="{{ route($is_affiliate ? 'affiliate.orders.index' : 'user-account.orders') }}"
                                class="tf-btn w-100 btn-fill animate-hover-btn radius-3 justify-content-center">
                                <span>سفارش های من</span>
                            </a>
                        </div>
                    </div> --}}
                </div>
            </div>
        </div>
    </section>
    <!-- page-cart -->
</x-layouts.main>