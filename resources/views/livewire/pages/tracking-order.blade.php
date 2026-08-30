<section>
    <div class="container">
        <div class="tw:flex tw:items-center tw:flex-col tw:justify-center tw:gap-4 tw:p-4">
            <div class="tf-login-form tw:min-w-full tw:lg:min-w-md">
                <form accept-charset="utf-8" wire:submit='submit'>
                    <div class="mb-4">
                        <div class="tf-field style-1">
                            <input wire:model='tracking_code' dir="ltr" id="login-tracking-code" placeholder="شناسه پیگیری سفارش که پس از خرید دریافت کردید" class="tw:text-gray-700! tw:placeholder:text-base tw:focus:placeholder:text-gray-500! tf-field tf-input tw:text-left tw:text-xl tw:p-4" type="text">
                            <label class="tf-field-label tw:text-gray-700!" for="login-tracking-code">@lang('Tracking code') *</label>
                        </div>
                        @error('tracking_code')
                            <p class="tw:p-2 tw:text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="mb-4">
                        <div class="tf-field style-1">
                            <input wire:model='phone_number' minlength="11" maxlength='11' dir="ltr" id="login-phone-number" placeholder="شماره تلفن همراه با صفر" class="tw:text-gray-700! tw:placeholder:text-base tw:focus:placeholder:text-gray-500! tf-field tf-input tw:text-left tw:text-xl tw:p-4" type="text">
                            <label class="tf-field-label tw:text-gray-700!" for="login-phone-number">@lang('Phone Number') *</label>
                        </div>
                        @error('phone_number')
                            <p class="tw:p-2 tw:text-red-500">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="bottom tw:my-3"> 
                        <div class="w-100">
                            <button type="submit" class="tw:disabled:bg-gray-300 tw:disabled:bg-gray-200 tw:disabled:border-0 tf-btn btn-fill animate-hover-btn radius-3 w-100 justify-content-center">
                                <span>جستجو</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
            @if ($order)
                <div>
                    @include('livewire.user-account.show-order')
                </div>
            @endif
        </div>
    </div>
</section>