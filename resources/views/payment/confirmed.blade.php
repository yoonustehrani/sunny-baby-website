<x-layouts.main :title="__('Payment confirmation')">
    <x-header />
    <!-- page-title -->
    <div class="tf-page-title">
        <div class="container-full">
            <div class="heading text-center">@lang('Payment confirmation')</div>
        </div>
    </div>
    <!-- /page-title -->
    @php
        $gateway = $transaction->getGateway();
    @endphp
    <!-- page-cart -->
    <section class="flat-spacing-11">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <h5 class="fw-5 mb_20 tw:text-green-900">&check;@lang('Payment successful')</h5>
                    <div class="tf-page-cart-checkout">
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
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- page-cart -->
</x-layouts.main>