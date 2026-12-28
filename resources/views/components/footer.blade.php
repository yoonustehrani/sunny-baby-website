<div class="tw:-mb-4">
    <svg id="visual" class="tw:w-full" viewBox="0 0 900 170" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1">
        <path class="tw:fill-[#ECEED1]" d="M0 106L21.5 111.8C43 117.7 86 129.3 128.8 130.7C171.7 132 214.3 123 257.2 107.5C300 92 343 70 385.8 67C428.7 64 471.3 80 514.2 82.8C557 85.7 600 75.3 642.8 82C685.7 88.7 728.3 112.3 771.2 109.8C814 107.3 857 78.7 878.5 64.3L900 50L900 201L878.5 201C857 201 814 201 771.2 201C728.3 201 685.7 201 642.8 201C600 201 557 201 514.2 201C471.3 201 428.7 201 385.8 201C343 201 300 201 257.2 201C214.3 201 171.7 201 128.8 201C86 201 43 201 21.5 201L0 201Z"></path>
        <path class="tw:fill-[#D9E5BD]" d="M0 122L21.5 129C43 136 86 150 128.8 154.3C171.7 158.7 214.3 153.3 257.2 142.7C300 132 343 116 385.8 114.8C428.7 113.7 471.3 127.3 514.2 132.2C557 137 600 133 642.8 137.2C685.7 141.3 728.3 153.7 771.2 156C814 158.3 857 150.7 878.5 146.8L900 143L900 201L878.5 201C857 201 814 201 771.2 201C728.3 201 685.7 201 642.8 201C600 201 557 201 514.2 201C471.3 201 428.7 201 385.8 201C343 201 300 201 257.2 201C214.3 201 171.7 201 128.8 201C86 201 43 201 21.5 201L0 201Z"></path>
    </svg>
</div>
@php
    $footerConfig = \App\Models\Setting::getConfig('footer');
@endphp
<footer id="footer" class="footer md-pb-70 tw:border-0! tw:bg-[#D9E5BD]">
    <div class="footer-wrap">
        <div class="footer-body">
            <div class="container">
                <div class="row">
                    <div class="col-xl-3 col-md-6 col-12">
                        <div class="footer-infor">
                            <div class="tw:w-48">
                                @isset($footerConfig['logo'])
                                    <a href="{{ route('home') }}" class="logo-header">
                                        <img class="tw:h-20" src="{{ asset('storage/' . $footerConfig['logo']) }}" alt="{{ $footerConfig['logo_alt'] ?? 'logo' }}">
                                    </a>
                                @endisset
                            </div>
                            <ul>
                                @isset($footerConfig['phone'])
                                    <li>
                                        <p><strong>شماره تماس: </strong><a href="tel:{{ trim(str_replace(' ', '', $footerConfig['phone'])) }}" dir="ltr" class="block [direction:ltr]">{{ $footerConfig['phone'] }}</a></p>
                                    </li>
                                @endisset
                                @isset($footerConfig['phone_description'])
                                    <li>
                                        <p>{{ $footerConfig['phone_description'] }}</p>
                                    </li>
                                @endisset
                                @isset($footerConfig['address'])
                                    <li>
                                        <p><strong>آدرس: </strong> {{ $footerConfig['address'] }}</p>
                                    </li>
                                @endisset
                            </ul>
                            @isset($footerConfig['map_url'])
                                <a href="{{ $footerConfig['map_url'] }}" target="_blank" class="tf-btn btn-line">روی نقشه<i class="icon icon-arrow1-top-left"></i></a>
                            @endisset
                            <ul class="tf-social-icon d-flex gap-10">
                                <li><a href="index.html#" class="box-icon w_34 round social-facebook social-line"><i class="icon fs-14 icon-fb"></i></a></li>
                                <li><a href="index.html#" class="box-icon w_34 round social-twiter social-line"><i class="icon fs-12 icon-Icon-x"></i></a></li>
                                <li><a href="index.html#" class="box-icon w_34 round social-instagram social-line"><i class="icon fs-14 icon-instagram"></i></a></li>
                                <li><a href="index.html#" class="box-icon w_34 round social-tiktok social-line"><i class="icon fs-14 icon-tiktok"></i></a></li>
                                <li><a href="index.html#" class="box-icon w_34 round social-pinterest social-line"><i class="icon fs-14 icon-pinterest-1"></i></a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 col-12 footer-col-block">
                        <div class="footer-heading footer-heading-desktop">
                            <h6>@lang('Useful links')</h6>
                        </div>
                        <div class="footer-heading footer-heading-moblie">
                            <h6>@lang('Useful links')</h6>
                        </div>
                        <ul class="footer-menu-list tf-collapse-content">
                            <li>
                                <a href="privacy-policy.html" class="footer-menu_item">@lang('Privacy Policy')</a>
                            </li>
                            <li>
                                <a href="{{ route('affiliate.dashboard') }}" class="footer-menu_item">@lang('Affiliate Panel')</a>
                            </li>
                            <li> 
                                <a href="shipping-delivery.html" class="footer-menu_item">@lang('Shipping')</a>
                            </li>
                            <li> 
                                <a href="terms-conditions.html" class="footer-menu_item">@lang('Terms & Conditions')</a>
                            </li>
                            <li> 
                                <a href="faq-1.html" class="footer-menu_item">@lang('FAQ’s')</a>
                            </li>
                            <li> 
                                <a href="compare.html" class="footer-menu_item">@lang('Compare')</a>
                            </li>
                            <li> 
                                <a href="wishlist.html" class="footer-menu_item">@lang('My Wishlist')</a>
                            </li>
                        </ul>
                    </div>
                    <div class="col-xl-3 col-md-6 col-12 footer-col-block">
                        <div class="footer-heading footer-heading-desktop">
                            <h6>@lang('About us')</h6>
                        </div>
                        <div class="footer-heading footer-heading-moblie">
                            <h6>@lang('About us')</h6>
                        </div>
                        <ul class="footer-menu-list tf-collapse-content">
                            <li>
                                <a href="about-us.html" class="footer-menu_item">@lang('Our Story')</a>
                            </li>
                            <li> 
                                <a href="our-store.html" class="footer-menu_item">@lang('Visit Our Store')</a>
                            </li>
                            <li> 
                                <a href="{{ route('pages.contact') }}" class="footer-menu_item">@lang('Contact Us')</a>
                            </li>
                            <li> 
                                <a href="login.html" class="footer-menu_item">@lang('Account')</a>
                            </li>
                        </ul>
                    </div>
                    <div class="col-xl-3 col-md-6 col-12">
                        @isset($footerConfig['enamad_url'])
                            <a referrerpolicy="origin" target="_blank" href="{{ $footerConfig['enamad_url'] }}">
                                <img referrerpolicy="origin" src="{{ asset('images/footer/enamad-one-star.png') }}" alt="نماد اعتماد الکترونیکی" class="tw:cursor-pointer">
                                <noscript>
                                    <img referrerpolicy='origin' src='{{ asset('images/footer/enamad-one-star.png') }}' alt='نماد اعتماد الکترونیکی' class="tw:cursor-pointer" >
                                </noscript>
                            </a>
                        @endisset
                        {{-- <div class="footer-newsletter footer-col-block">
                            <div class="footer-heading footer-heading-desktop">
                                <h6>Sign Up for Email</h6>
                            </div>
                            <div class="footer-heading footer-heading-moblie">
                                <h6>Sign Up for Email</h6>
                            </div>
                            <div class="tf-collapse-content">
                                <div class="footer-menu_item">Sign up to get first dibs on new arrivals, sales, exclusive content, events and more!</div>
                                <form class="form-newsletter subscribe-form" id="" action="index.html#" method="post" accept-charset="utf-8" data-mailchimp="true">
                                    <div class="subscribe-content">
                                        <fieldset class="email">
                                            <input type="email" name="email-form" class="subscribe-email" placeholder="Enter your email...." tabindex="0" aria-required="true">
                                        </fieldset>
                                        <div class="button-submit">
                                            <button id="" class="subscribe-button tf-btn btn-sm radius-3 btn-fill btn-icon animate-hover-btn" type="button">Subscribe<i class="icon icon-arrow1-top-left"></i></button>
                                        </div>
                                    </div>
                                    <div class="subscribe-msg"></div>
                                </form>
                                <div class="tf-cur">
                                    <div class="tf-currencies">
                                        <select class="image-select center style-default type-currencies">
                                            <option data-thumbnail="images/country/fr.svg">EUR <span>€ | France</span></option>
                                            <option data-thumbnail="images/country/de.svg">EUR <span>€ | Germany</span></option>
                                            <option selected data-thumbnail="images/country/us.svg">USD <span>$ | United States</span></option>
                                            <option data-thumbnail="images/country/vn.svg">VND <span>₫ | Vietnam</span></option>
                                        </select>
                                    </div>
                                    <div class="tf-languages">
                                        <select class="image-select center style-default type-languages">
                                            <option>English</option>
                                            <option>العربية</option>
                                            <option>简体中文</option>
                                            <option>اردو</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div> --}}
                    </div>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <div class="container">
                <div class="row">
                    <div class="col-12">
                        <div class="footer-bottom-wrap d-flex gap-20 flex-wrap justify-content-between align-items-center">
                            <div class="footer-menu_item" dir="ltr">© 2024 {{ config('app.name') }}. All Rights Reserved</div>
                            <div class="tw:flex tw:items-center tw:gap-3">
                                <img class="tw:h-5 tw:w-auto" src="{{ asset('images/footer/zp-logo.svg') }}" alt="">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>