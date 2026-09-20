<div>
<section class="flat-spacing-11">
    <div
        wire:loading.flex
        wire:target="submit"
        class="tw:bg-white tw:z-9999999 tw:top-0 tw:left-0 tw:fixed tw:h-full tw:w-full tw:flex-col tw:items-center tw:justify-center tw:gap-3"
    >
        <x-spinner />
        <div class="tw:font-bold tw:text-lg">
            در حال پردازش
        </div>
    </div>
    <div
        x-data="{ redirecting: false }"
        x-on:payment-redirecting.window="redirecting = true"
        x-show="redirecting"
        x-cloak
        class="tw:fixed tw:inset-0 tw:z-[9999999] tw:bg-white tw:flex-col tw:items-center tw:justify-center tw:gap-3"
        :class='redirecting ? "tw:flex" : ""'
    >
        <x-spinner />

        <div class="tw:font-bold tw:text-lg">
            در حال انتقال به صفحه پرداخت
        </div>
    </div>
    <div class="container">
        <div class="tf-page-cart-wrap layout-2">
            <div class="tf-page-cart-item">
                @if ($errors->any())                    
                @php
                    $messages   = $errors->all();
                    $first      = $messages[0] ?? null;
                    $extraCount = count($messages) - 1;
                    $summary    = $first
                        ? ($extraCount > 0
                            ? "$first ". __("and :number more errors", ['number' => $extraCount]) . "."
                            : $first)
                        : null;
                @endphp
                     <p id="error-summary" x-data='{}' x-init='$el.scrollIntoView({block: "end", inline: "nearest"});' class="tw:text-red-500 tw:pb-4 tw:font-bold">{{ $summary }}</p>
                @endif
                <section class="tw:my-4 tw:bg-white tw:p-6 tw:rounded-md">
                    <div class="tw:font-bold tw:text-3xl tw:mb-4">انتخاب شیوه ثبت سفارش</div>
                    <x-error name='form.checkout_type'/>
                    <div class="tw:grid tw:grid-cols-1 tw:lg:grid-cols-2 tw:gap-2">
                        <label for="{{ str_replace('\\', '-', \App\Enums\CheckoutType::DEFAULT->name) }}" class="tw:flex tw:cursor-pointer tw:items-center tw:justify-between tw:p-4 tw:border tw:rounded-md tw:border-black/10 tw:shadow-sm">
                            <div class="tw:flex tw:gap-4 tw:items-center">
                                <div class="tw:bg-white tw:dark:bg-gray-100 tw:rounded-full tw:w-4 tw:h-4 tw:flex tw:flex-shrink-0 tw:justify-center tw:items-center tw:relative">
                                    <input id="{{ str_replace('\\', '-', \App\Enums\CheckoutType::DEFAULT->name) }}" wire:model.live='form.checkout_type' value='{{ \App\Enums\CheckoutType::DEFAULT->value }}' type="radio" class="checkbox tw:appearance-none tw:focus:opacity-100 tw:focus:ring-2 tw:focus:ring-offset-2 tw:focus:ring-indigo-700 tw:focus:outline-none tw:border tw:rounded-full tw:border-gray-400 tw:absolute tw:cursor-pointer tw:w-full tw:h-full tw:checked:border-none" />
                                    <div class="check-icon tw:hidden tw:border-4 tw:border-indigo-700 tw:rounded-full tw:w-full tw:h-full tw:z-1"></div>
                                </div>
                                <div class="tw:flex tw:flex-col tw:gap-2">
                                    <h4 class="tw:text-base tw:font-bold">ثبت سفارش عادی</h4>
                                    <p class="tw:text-xs tw:font-normal">پس از پرداخت در مرحله پردازش قرار خواهد گرفت</p>
                                </div>
                            </div>
                        </label>
                        <label for="{{ str_replace('\\', '-', \App\Enums\CheckoutType::MUTABLE_ORDER->name) }}" class="tw:flex tw:cursor-pointer tw:items-center tw:justify-between tw:p-4 tw:border tw:rounded-md tw:border-black/10 tw:shadow-sm">
                            <div class="tw:flex tw:gap-4 tw:items-center">
                                <div class="tw:bg-white tw:dark:bg-gray-100 tw:rounded-full tw:w-4 tw:h-4 tw:flex tw:flex-shrink-0 tw:justify-center tw:items-center tw:relative">
                                    <input id="{{ str_replace('\\', '-', \App\Enums\CheckoutType::MUTABLE_ORDER->name) }}" wire:model.live='form.checkout_type' value='{{ \App\Enums\CheckoutType::MUTABLE_ORDER->value }}' type="radio" class="checkbox tw:appearance-none tw:focus:opacity-100 tw:focus:ring-2 tw:focus:ring-offset-2 tw:focus:ring-indigo-700 tw:focus:outline-none tw:border tw:rounded-full tw:border-gray-400 tw:absolute tw:cursor-pointer tw:w-full tw:h-full tw:checked:border-none" />
                                    <div class="check-icon tw:hidden tw:border-4 tw:border-indigo-700 tw:rounded-full tw:w-full tw:h-full tw:z-1"></div>
                                </div>
                                <div class="tw:flex tw:flex-col tw:gap-2">
                                    <h4 class="tw:text-base tw:font-bold">ثبت سفارش به روش تشکیل سبد خرید</h4>
                                    <p class="tw:text-xs tw:font-normal">سفارش شما به مدت یک هفته نزد ما خواهد بود و میتوانید طی این مدت زمان به سفارش خود محصولات دیگری اضافه کنید</p>
                                </div>
                            </div>
                        </label>
                        @auth
                            <label for="{{ str_replace('\\', '-', \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER->name) }}" class="tw:col-span-full tw:flex tw:cursor-pointer tw:items-center tw:justify-between tw:p-4 tw:border tw:rounded-md tw:border-black/10 tw:shadow-sm">
                                <div class="tw:flex tw:gap-4 tw:items-center">
                                    <div class="tw:bg-white tw:dark:bg-gray-100 tw:rounded-full tw:w-4 tw:h-4 tw:flex tw:flex-shrink-0 tw:justify-center tw:items-center tw:relative">
                                        <input id="{{ str_replace('\\', '-', \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER->name) }}" wire:model.live='form.checkout_type' value='{{ \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER->value }}' type="radio" class="checkbox tw:appearance-none tw:focus:opacity-100 tw:focus:ring-2 tw:focus:ring-offset-2 tw:focus:ring-indigo-700 tw:focus:outline-none tw:border tw:rounded-full tw:border-gray-400 tw:absolute tw:cursor-pointer tw:w-full tw:h-full tw:checked:border-none" />
                                        <div class="check-icon tw:hidden tw:border-4 tw:border-indigo-700 tw:rounded-full tw:w-full tw:h-full tw:z-1"></div>
                                    </div>
                                    <div class="tw:flex tw:flex-col tw:gap-2">
                                        <h4 class="tw:text-base tw:font-bold">ثبت سفارش به روش افزودن به سبد خرید قبلی</h4>
                                        <p class="tw:text-xs tw:font-normal">تنها اگر قبلا از روش تشکیل سبد خرید استفاده کرده اید می توانید با این گزینه به سفارش قبلی خود سفارش جاری را اضافه کنید.</p>
                                    </div>
                                </div>
                            </label>
                        @else
                            <div wire:click='$dispatch("semi-protected-route")' for="{{ str_replace('\\', '-', \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER->name) }}" class="tw:col-span-full tw:flex tw:cursor-pointer tw:items-center tw:justify-between tw:p-4 tw:border tw:rounded-md tw:border-black/10 tw:shadow-sm">
                                <div class="tw:flex tw:gap-4 tw:items-center">
                                    <div class="tw:bg-white tw:dark:bg-gray-100 tw:rounded-full tw:w-4 tw:h-4 tw:flex tw:flex-shrink-0 tw:justify-center tw:items-center tw:relative">
                                        <input @disabled(! isset($user)) id="{{ str_replace('\\', '-', \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER->name) }}" wire:model.live='form.checkout_type' value='{{ \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER->value }}' type="radio" class="checkbox tw:appearance-none tw:focus:opacity-100 tw:focus:ring-2 tw:focus:ring-offset-2 tw:focus:ring-indigo-700 tw:focus:outline-none tw:border tw:rounded-full tw:border-gray-400 tw:absolute tw:cursor-pointer tw:w-full tw:h-full tw:checked:border-none" />
                                        <div class="check-icon tw:hidden tw:border-4 tw:border-indigo-700 tw:rounded-full tw:w-full tw:h-full tw:z-1"></div>
                                    </div>
                                    <div class="tw:flex tw:flex-col tw:gap-2">
                                        <h4 class="tw:text-base tw:font-bold">ثبت سفارش به روش افزودن به سبد خرید قبلی</h4>
                                        <p class="tw:text-xs tw:font-normal">تنها اگر قبلا از روش تشکیل سبد خرید استفاده کرده اید می توانید با این گزینه به سفارش قبلی خود سفارش جاری را اضافه کنید.</p>
                                    </div>
                                </div>
                            </div>
                        @endauth
                    </div>
                    <div class="tw:my-5">
                        @if ($form->checkout_type == \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER && isset($suspended_orders))
                            <p class="tw:font-bold tw:mb-3">انتخاب سبد خرید قبلی</p>
                            <x-error name='form.mutable_order_id'/>
                            @if ($suspended_orders->count() > 0)
                                <ul class="tw:flex tw:flex-col tw:gap-2 tw:rounded-lg tw:p-3">
                                    @foreach ($suspended_orders as $order)
                                        <label for="order-p-{{ $order->getKey() }}" class="tw:cursor-pointer tw:flex tw:gap-2 tw:items-center">
                                            <div class="tw:bg-white tw:dark:bg-gray-100 tw:rounded-full tw:w-4 tw:h-4 tw:flex tw:flex-shrink-0 tw:justify-center tw:items-center tw:relative">
                                                <input @disabled(! isset($user)) id="order-p-{{ $order->getKey() }}" wire:model.live='form.mutable_order_id' value='{{ $order->getKey() }}' type="radio" class="checkbox tw:appearance-none tw:focus:opacity-100 tw:focus:ring-2 tw:focus:ring-offset-2 tw:focus:ring-indigo-700 tw:focus:outline-none tw:border tw:rounded-full tw:border-gray-400 tw:absolute tw:cursor-pointer tw:w-full tw:h-full tw:checked:border-none" />
                                                <div class="check-icon tw:hidden tw:border-4 tw:border-indigo-700 tw:rounded-full tw:w-full tw:h-full tw:z-1"></div>
                                            </div>
                                            <span class="tw:font-normal">سفارش به شناسه {{ $order->tracking_code }}</span>
                                        </label>
                                        @if (! $loop->last)
                                            <hr>
                                        @endif
                                    @endforeach
                                </ul>
                                <div class="tw:flex tw:flex-col tw:gap-2 tw:rounded-lg tw:p-3 tw:mt-3">
                                    <label for="finalize" class="tw:font-normal tw:flex tw:items-center tw:gap-2">
                                        <input wire:model.live='form.finalize' id="finalize" type="checkbox" class="tf-check">
                                        نهایی کردن سبد خرید و ارسال مرسولات
                                    </label>
                                    <p class="tw:text-sm">با انتخاب این گزینه باید شیوه ارسال محصول را انتخاب کنید و ما پس از بررسی، کل محصولات خریداری شده را به آدرس شما ارسال می کنیم.</p>
                                </div>
                            @else
                                <p class="tw:font-normal tw:bg-red-100 tw:text-red-500 tw:p-2 tw:rounded-md">سبد خرید فعالی ندارید.</p>
                            @endif
                        @endif
                    </div>
                </section>
                @if ($address_required)
                    <div class="form-checkout">
                        <h5 class="fw-5 mb_20">@lang('Billing details')</h5>
                        <div class="box grid-2">
                            <fieldset class="fieldset">
                                <label for="fullname">@lang('Fullname')</label>
                                <input required type="text" wire:model.live.blur='form.fullname' id="fullname">
                                <x-error name='form.fullname'/>
                            </fieldset>
                            <fieldset class="fieldset">
                                <label for="phone">@lang('Phone Number')</label>
                                <input required type="text" wire:model.live.blur='form.phone' id="phone">
                                <x-error name='form.phone'/>
                            </fieldset>
                        </div>
                        <div class="box grid-2">
                            <div>
                                <livewire:search-model-input required modelClass='\App\Models\Province' :value='$form->provinceId' name='province' :label='__("Province")'/>
                                <x-error name='form.provinceId'/>
                            </div>
                            @if ($form->provinceId)
                                <div>
                                    <livewire:search-model-input required where="province_id='{{ $form->provinceId }}'" modelClass='\App\Models\City' :value='$form->cityId' name='city' :label='__("City") . "/" . __("Town")'/>
                                    <x-error name='form.cityId'/>
                                </div>
                            @endif
                            
                        </div>
                        <fieldset class="box fieldset">
                            <label for="zip">@lang('Zip')</label>
                            <input type="text" wire:model.live.blur='form.zip' id="zip" placeholder="اگر کد پستی ندارید خالی بگذارید.">
                            <x-error name='form.zip'/>
                        </fieldset>
                        <fieldset class="box fieldset">
                            <label for="address">@lang('Address')</label>
                            <textarea required wire:model.live.blur='form.address' id="address"></textarea>
                            <x-error name='form.address'/>
                        </fieldset>
                    </div>
                @endif
                <div>
                    <fieldset class="box fieldset">
                        <label for="note">@lang('Order notes') (@lang('optional'))</label>
                        <textarea wire:model.live.blur='form.note' id="note"></textarea>
                        <x-error name='form.note'/>
                    </fieldset>
                </div>
            </div>
            <div class="tf-page-cart-footer">
                <div class="tf-cart-footer-inner">
                    <h5 class="fw-5 mb_20">@lang('Your order')</h5>
                    <div class="tf-page-cart-checkout widget-wrap-checkout">
                        @auth
                            <div class="tw:flex tw:gap-3 tw:items-center">
                                <h5 class="fw-3">@lang('User')</h5>
                                <div class="tw:border-r tw:border-gray-400 tw:px-4">
                                    @if(auth()->user()->name) {{ auth()->user()->name }} - @endif {{ auth()->user()->phone_number }}
                                </div>
                            </div>
                            <hr class="tw:border-gray-400/80">
                        @endauth
                        <ul class="wrap-checkout-product">
                            @foreach (\App\Facades\Cart::all() as $key => $item)
                                <x-checkout.order-item wire:key="cart-item-{{ $item['product']->id }}" :product="$item['product']" :quantity="$item['quantity']"/>
                            @endforeach
                        </ul>
                        <div class="coupon-box">
                            <input type="text" wire:model.blur='discount_code' placeholder="@lang('Discount code')">
                            <button wire:click='applyDiscountCode' type="button" class="tf-btn btn-sm radius-3 btn-fill btn-icon animate-hover-btn">@lang('Apply')</button>
                        </div>
                        <x-error name='discount_code'/>
                        @foreach ($form->discounts as $discount)
                            <x-checkout.discount-item :$discount/>
                        @endforeach
                        <div class="d-flex justify-content-between">
                            <h6 class="tw:text-base">@lang('Order total')</h6>
                            <h6 class="tw:font-bold tw:text-base">{{ format_price($cart_total) }}</h6>
                        </div>
                        @isset($order_discount)
                            <div class="d-flex justify-content-between line pb_20">
                                <h6 class="tw:text-base">@lang('Order discount')</h6>
                                <h6 class="tw:font-bold tw:text-base">{{ format_price($order_discount) }}</h6>
                            </div>
                            <div class="d-flex justify-content-between">
                                <h6 class="tw:text-base">@lang('Total')</h6>
                                <h6 class="tw:font-bold tw:text-base">{{ format_price($cart_total - $order_discount) }}</h6>
                            </div>
                        @endisset
                        <hr class="tw:border-gray-400/80">
                        @if (
                            $form->getAddressForShipment()
                            && (
                               $form->checkout_type == \App\Enums\CheckoutType::DEFAULT  
                               || ($form->checkout_type == \App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER && $form->finalize)
                            )
                        )
                            <div class="tw:font-bold tw:text-lg">انتخاب شیوه ارسال محصول</div>
                            <x-error name='form.carrier_class'/>
                            {{-- @php
                                $active_carriers = collect(\App\Facades\Shipping::carriers())
                                    ->map(fn($x) => get_carrier($x, $form->getAddressForShipment(), $total_weight))
                                    ->filter(fn($x) => $x->isActive())
                                    ->keyBy(fn($x) => $x::class);
                            @endphp --}}
                            @foreach ($active_carriers as $carrierClass => $carrier)
                                <label for="{{ str_replace('\\', '-', $carrierClass) }}" class="tw:flex tw:cursor-pointer tw:items-center tw:justify-between tw:p-4 tw:border tw:rounded-md tw:border-black/10 tw:shadow-sm">
                                    <div class="tw:flex tw:gap-4 tw:items-center">
                                        <div class="tw:bg-white tw:dark:bg-gray-100 tw:rounded-full tw:w-4 tw:h-4 tw:flex tw:flex-shrink-0 tw:justify-center tw:items-center tw:relative">
                                            {{-- || $active_carriers->count() == 1 --}}
                                            <input id="{{ str_replace('\\', '-', $carrierClass) }}" wire:model.live='form.carrier_class' value='{{ $carrierClass }}' type="radio" class="checkbox tw:appearance-none tw:focus:opacity-100 tw:focus:ring-2 tw:focus:ring-offset-2 tw:focus:ring-indigo-700 tw:focus:outline-none tw:border tw:rounded-full tw:border-gray-400 tw:absolute tw:cursor-pointer tw:w-full tw:h-full tw:checked:border-none" />
                                            <div class="check-icon tw:hidden tw:border-4 tw:border-indigo-700 tw:rounded-full tw:w-full tw:h-full tw:z-1"></div>
                                        </div>
                                        <div class="tw:flex tw:flex-col tw:gap-2">
                                            <h4 class="tw:text-base tw:font-bold">{{ $carrier->getName() }}</h4>
                                            <p class="tw:text-xs">{{ $carrier->getDescription() }}</p>
                                        </div>
                                        <span>-</span>
                                        <span>{{ $carrier->getPriceLabel() }}</span>
                                    </div>
                                    <img class="tw:h-12 tw:w-auto" src="{{ $carrier->getLogoUrl() }}" alt="{{ $carrier->getName() }}">
                                </label>
                            @endforeach
                            {{-- <hr class="tw:border-gray-400/80"> --}}
                            <div class="d-flex justify-content-between line pb_20 tw:mt-3">
                                <h6 class="tw:text-sm">@lang('Total weight')</h6>
                                <h6 class="total tw:text-sm">{{ number_format($total_weight) }} گرم</h6>
                            </div>
                            @if ($form->carrier_class)
                                <div class="tw:flex tw:flex-col tw:gap-4 line pb_20">
                                    <div class="d-flex justify-content-between">
                                        <h6 class="tw:text-sm">@lang('Subtotal')</h6>
                                        <h6 class="total tw:text-sm">{{ format_price($cart_total) }}</h6>
                                    </div>
                                    @isset($order_discount)
                                    <div class="d-flex justify-content-between">
                                        <h6 class="tw:text-sm">@lang('Order discount')</h6>
                                        <h6 class="total tw:text-sm">{{ format_price($order_discount) }}</h6>
                                    </div>
                                    @endisset
                                    <div class="d-flex justify-content-between">
                                        <h6 class="tw:text-sm">@lang('Shipping fare')</h6>
                                        <h6 class="total tw:text-sm">{{ get_carrier($form->carrier_class, $form->getAddressForShipment(), $total_weight)->getPriceLabel() }}</h6>
                                    </div>
                                    @isset($shipping_discount)
                                    <div class="d-flex justify-content-between">
                                        <h6 class="tw:text-sm">@lang('Shipping discount')</h6>
                                        <h6 class="total tw:text-sm">{{ format_price($shipping_discount) }}</h6>
                                    </div>
                                    @endisset
                                    <div class="d-flex justify-content-between">
                                        <h6 class="fw-5">@lang('To be paid')</h6>
                                        <h6 class="total fw-5">{{ format_price($total) }}</h6>
                                    </div>
                                </div>
                            @endif
                        @endif
                        <div class="wd-check-payment">
                            <div class="tw:font-bold tw:text-lg tw:mb-6">انتخاب شیوه پرداخت</div>
                            <x-error name='form.payment_gateway'/>
                            <div class="tw:grid tw:grid-cols-1 tw:gap-8 tw:mb-6">
                                @foreach ($payment_gateways as $key => $gateway)
                                    <label for="{{ str_replace('\\', '-', $key) }}" wire:key='{{ $key }}' class="fieldset-radio tw:items-center! tw:justify-between!">
                                        <div class="tw:flex tw:flex-col tw:gap-2">
                                            <div class="tw:flex tw:gap-2 tw:items-center">
                                                <input type="radio" value="{{ $key }}" wire:model='form.payment_gateway' name='payment_gateway' id="{{ str_replace('\\', '-', $key) }}" class="tf-check">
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
                                    </label>
                                @endforeach
                            </div>
                            <hr class="tw:border-gray-400/80">
                            <p class="text_black-2 tw:text-sm mb_20">اطلاعات شخصی شما برای پردازش سفارش، پشتیبانی از تجربه شما در این وبسایت و سایر اهداف شرح داده شده در <a href="terms-conditions.html" class="text-decoration-underline">سیاست حفظ حریم خصوصی</a> ما استفاده خواهد شد.</p>
                            {{-- <p class="text_black-2 mb_20">Your personal data will be used to process your order, support your experience throughout this website, and for other purposes described in our <a href="privacy-policy.html" class="text-decoration-underline">privacy policy</a>.</p> --}}
                            {{-- <div class="box-checkbox fieldset-radio mb_20">
                                <input type="checkbox" id="check-agree" class="tf-check">
                                <label for="check-agree" class="text_black-2"><a href="terms-conditions.html" class="text-decoration-underline">شرایط و قوانین سایت</a> را مطالعه کرده‌ام و می‌پذیرم.</label>
                            </div> --}}
                        </div>
                        <button type="button" x-on:click='document.getElementById("error-summary")?.remove()' wire:click='submit' class="tf-btn radius-3 btn-fill btn-icon animate-hover-btn justify-content-center">@lang('Place order')</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
</div>