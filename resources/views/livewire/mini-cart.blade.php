<div class="modal-dialog">
    <div class="modal-content">
        <div class="header">
            <div class="title fw-5">@lang('Shopping cart')</div>
            <span class="icon-close icon-close-popup" data-bs-dismiss="modal"></span>
        </div>
        <div class="wrap">
            {{-- <div class="tf-mini-cart-threshold">
                <div class="tf-progress-bar">
                    @php
                        $percentage = $sums['total'] / 1_000_000;
                    @endphp
                    <span style="width: {{ $percentage > 1 ? 100 : intval($percentage * 100) }}%;"></span>
                </div>
                <div class="tf-progress-msg">
                    @lang('Buy :amount more to enjoy :feature', ['amount' => '۱ میلیون تومان', 'feature' => __('Free Shipping')]).
                </div>
            </div> --}}
            <div class="tf-mini-cart-wrap">
                <div class="tf-mini-cart-main">
                    <div class="tf-mini-cart-sroll">
                        <div class="tf-mini-cart-items">
                            @foreach ($items as $item)
                            <x-cart.mini-item-row :key='$item->product->getKey()' :$item />
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="tf-mini-cart-bottom">
                    <div class="tf-mini-cart-bottom-wrap">
                        <div class="tf-cart-totals-discounts">
                            <div class="tf-cart-total">@lang('Total')</div>
                            <div class="tf-totals-total-value fw-6">{{ format_price($sums['total']) }}</div>
                        </div>
                        <div class="tf-cart-tax">@lang("Taxes and shipping calculated at checkout")</div>
                        <div class="tf-mini-cart-line"></div>
                        <div class="tf-mini-cart-view-checkout">
                            <a href="{{ route('cart') }}"
                                class="tf-btn btn-outline radius-3 link w-100 justify-content-center">@lang("View cart")</a>
                            <a href="{{ route('checkout') }}"
                                class="tf-btn btn-fill animate-hover-btn radius-3 w-100 justify-content-center"><span>@lang("Check out")</span></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>