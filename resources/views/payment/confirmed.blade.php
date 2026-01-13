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
        $gateway = get_payment_gateway($transaction->method, $transaction);
    @endphp
    <!-- page-cart -->
    <section class="flat-spacing-11">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-6">
                    <h5 class="fw-5 mb_20 tw:text-green-900">&check;@lang('Payment successful')</h5>
                    <div class="tf-page-cart-checkout">
                        <div class="d-flex align-items-center justify-content-between mb_15">
                            <div class="fs-18">تاریخ</div>
                            <p>{{ jalali($transaction->paid_at) }}<br>{{ $transaction->paid_at->format('H:i:s') }}</p>
                        </div>
                        <div class="d-flex align-items-center justify-content-between mb_15">
                            <div class="fs-18">روش پرداختی</div>
                            <p>{{ $gateway->getName() }}</p>
                        </div>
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
                        {{-- <div class="d-flex gap-10">
                            <a href="checkout.html"
                                class="tf-btn w-100 btn-outline animate-hover-btn rounded-0 justify-content-center">
                                <span>انصراف</span>
                            </a>
                            <a href="payment-confirmation.html#"
                                class="tf-btn w-100 btn-fill animate-hover-btn radius-3 justify-content-center">
                                <span>تایید</span>
                            </a>
                        </div> --}}
                    </div>
                </div>
            </div>
        </div>
    </section>
    <!-- page-cart -->
</x-layouts.main>