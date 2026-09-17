<div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
        <div class="header">
            <div class="demo-title">@lang('Login')/@lang('Register')</div>
            <span class="icon-close icon-close-popup" data-bs-dismiss="modal"></span>
        </div>
        @guest
        <div class="tf-login-form">
            <form accept-charset="utf-8" wire:submit='submit'>
                @csrf
                @if ($final)
                    <div class="tw:my-3 tw:flex tw:items-center tw:gap-3">شماره تلفن: {{ $phone_number }}
                        <button type="button" wire:click='prev' class="tw:flex tw:items-center tw:gap-1">
                            <span>ویرایش</span>
                            <svg height="16" width="16" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <path d="M3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25z"/>
                                <path d="M20.71 7.04a1 1 0 0 0 0-1.41l-2.34-2.34a1 1 0 0 0-1.41 0l-1.83 1.83 3.75 3.75 1.83-1.83z"/>
                            </svg>
                        </button>
                    </div>
                    <div x-data="{seconds: 0}">
                        <button 
                        :disabled="seconds>0"
                        x-on:next-opt-request.window='seconds=Math.round((new Date($event.detail.datetime) - new Date())/1000);setInterval(() => seconds -= 1, 1000)'
                        wire:click='resendCode' type="button" class="tw:disabled:text-gray-600">
                            <span>ارسال مجدد</span>
                            <span x-cloak x-show='seconds>0' x-text='"در " + seconds + " ثانیه"'></span>
                        </button>
                    </div>
                @endif
                <div class="tf-field style-1">
                    @if ($final)
                        <input wire:model='code' minlength="4" maxlength='4' dir="ltr" id="login-code" placeholder="کد چهار رقمی ارسال شده به شماره همراه شما" class="tw:text-gray-700! tw:placeholder:text-base tw:focus:placeholder:text-gray-500! tf-field tf-input tw:text-left tw:text-xl tw:p-4" type="text">
                    @else
                        <input wire:model='phone_number' minlength="11" maxlength='11' dir="ltr" id="login-phone-number" placeholder="شماره تلفن همراه با صفر" class="tw:text-gray-700! tw:placeholder:text-base tw:focus:placeholder:text-gray-500! tf-field tf-input tw:text-left tw:text-xl tw:p-4" type="text">
                    @endif
                    <label class="tf-field-label tw:text-gray-700!" for="login-phone-number">@lang($final ? 'OTP code' : 'Phone Number') *</label>
                </div>
                @error('code')
                    <p class="tw:p-2 tw:text-red-500">{{ $message }}</p>
                @enderror
                @error('phone_number')
                    <p class="tw:p-2 tw:text-red-500">{{ $message }}</p>
                @enderror
                <div class="bottom"> 
                    <div class="w-100">
                        <button type="submit" class="tf-btn btn-fill animate-hover-btn radius-3 w-100 justify-content-center">
                            <span>{{ $final ? __('Login') : __('Request OTP') }}</span>
                        </button>
                    </div>
                    {{-- <div class="w-100">
                        <a href="index.html#register" data-bs-toggle="modal" class="btn-link fw-6 w-100 link">
                            New customer? Create your account
                            <i class="icon icon-arrow1-top-left"></i>
                        </a>
                    </div> --}}
                </div>
            </form>
        </div>
        @else
        <p>شما وارد حساب خود شده اید.</p>
        @endguest
    </div>
</div>