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
                <section class="tw:w-full tw:max-w-5xl tw:mx-auto tw:p-6 tw:sm:p-8 tw:bg-white tw:rounded-3xl tw:border tw:border-gray-100 tw:shadow-sm tw:mb-5">
                    <!-- Header -->
                    <div class="tw:mb-7 tw:text-right">
                        <h2 class="tw:text-xl tw:sm:text-2xl tw:font-bold tw:text-gray-900">
                        انتخاب شیوه ثبت سفارش
                        </h2>
                        <p class="tw:mt-1.5 tw:text-sm tw:text-gray-500">
                        لطفاً یکی از روش‌های زیر را برای ثبت سفارش خود انتخاب کنید:
                        </p>
                    </div>
                    <x-error name='form.checkout_type'/>
                    <div role="radiogroup" aria-label="انتخاب شیوه ثبت سفارش" class="tw:grid tw:grid-cols-1 tw:md:grid-cols-3 tw:gap-4 tw:items-stretch">
                        <x-checkout.type-label :type='\App\Enums\CheckoutType::DEFAULT' :current='$form->checkout_type'
                            tag='پیشفرض' title='عادی' subtitle='پس از پرداخت در مرحله پردازش قرار خواهد گرفت' icon='heroicon-o-cube'/>
                        <x-checkout.type-label :type='\App\Enums\CheckoutType::MUTABLE_ORDER' :current='$form->checkout_type'
                            tag='نگهداری ۷ روزه' title='تشکیل سبد خرید' subtitle='سفارش شما به مدت یک هفته نزد ما نگهداری می‌شود تا بتوانید طی این مدت محصولات دیگری به آن اضافه کنید.' icon='heroicon-o-clock'/>
                        @auth
                            <x-checkout.type-label :type='\App\Enums\CheckoutType::ADD_TO_PREVIOUS_ORDER' :current='$form->checkout_type'
                                tag='ادغام سفارش' title='افزودن به سبد خرید قبلی' subtitle='اگر قبلاً سفارش در حال انتظار (سبد خرید) ثبت کرده‌اید، این سفارش را به همان سفارش قبلی ملحق کنید.' icon='heroicon-o-plus'/>    
                        @else
                        <div wire:click='$dispatch("semi-protected-route")' class="tw:group tw:relative tw:flex tw:flex-col tw:justify-between tw:p-5 tw:rounded-2xl tw:border tw:border-gray-200 tw:bg-white tw:cursor-pointer tw:transition-all tw:hover:border-indigo-300 tw:hover:bg-gray-50/60 tw:focus-within:ring-4 tw:focus-within:ring-indigo-500/20">
                            <div>
                                <!-- Top Row -->
                                <div class="tw:flex tw:items-center tw:justify-between tw:gap-2 tw:mb-4 tw:pt-1">
                                <div class="tw:flex tw:items-center tw:gap-2.5">
                                    <!-- Custom Radio Circle -->
                                    <span class="tw:flex tw:items-center tw:justify-center tw:w-5 tw:h-5 tw:rounded-full tw:border-2 tw:border-gray-300 tw:bg-white tw:group-hover:border-indigo-400 tw:transition-colors">
                                    <span class="tw:w-2.5 tw:h-2.5 tw:rounded-full tw:bg-transparent"></span>
                                    </span>

                                    <!-- Cart Icon -->
                                    <span class="tw:flex tw:items-center tw:justify-center tw:w-9 tw:h-9 tw:rounded-xl tw:bg-gray-100 tw:text-gray-600 tw:group-hover:bg-indigo-50 tw:group-hover:text-indigo-600 tw:transition-colors">
                                        <x-heroicon-o-plus class="tw:w-5 tw:h-5"/>
                                    </span>
                                </div>

                                <span class="tw:px-2.5 tw:py-1 tw:text-xs tw:font-medium tw:text-gray-600 tw:bg-gray-100 tw:rounded-full">
                                    ادغام سفارش
                                </span>
                                </div>

                                <!-- Title & Description -->
                                <h3 class="tw:text-base tw:font-bold tw:text-gray-900 tw:mb-1.5">
                                افزودن به سبد خرید قبلی
                                </h3>
                                <p class="tw:text-xs tw:leading-relaxed tw:text-gray-500">
                                اگر قبلاً سفارش در حال انتظار (سبد خرید) ثبت کرده‌اید، این سفارش را به همان سفارش قبلی ملحق کنید.
                                </p>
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
                                    <livewire:search-model-input 
                                        wire:key='province-{{ $form->provinceId }}-cities'
                                        required
                                        where="province_id='{{ $form->provinceId }}'"
                                        modelClass='\App\Models\City'
                                        :value='$form->cityId'
                                        name='city'
                                        :label='__("City") . "/" . __("Town")'
                                    />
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
                            <div class="tw:flex tw:gap-2 tw:items-center">
                                <x-heroicon-s-user class="tw:size-6"/>
                                <span class="tw:font-bold">
                                    @if(auth()->user()->name) {{ auth()->user()->name }} - @endif {{ auth()->user()->phone_number }}
                                </span>
                            </div>
                            <hr class="tw:border-gray-400/80">
                        @endauth
                        <ul class="wrap-checkout-product">
                            @foreach ($cart->all() as $item)
                                <x-checkout.order-item-row :$item/>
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
                        @if ($active_carriers)
                            <div class="tw:font-bold tw:text-lg">انتخاب شیوه ارسال محصول</div>
                            <x-error name='form.carrier_class'/>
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
                            @if ($form->carrier_class && $current_carrier)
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
                                        <h6 class="total tw:text-sm">{{ $current_carrier->getPriceLabel() }}</h6>
                                    </div>
                                    @if(isset($shipping_discount) && $shipping_discount > 0)
                                    <div class="d-flex justify-content-between">
                                        <h6 class="tw:text-sm">@lang('Shipping discount')</h6>
                                        <h6 class="total tw:text-sm">{{ format_price($shipping_discount) }}</h6>
                                    </div>
                                    @endif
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
                                @forelse ($payment_gateways as $key => $gateway)
                                    <x-checkout.payment-method-item :$key :$gateway/>
                                @empty
                                    <p>هیچ درگاه پرداختی تنظیم نشده.</p>
                                @endforelse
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