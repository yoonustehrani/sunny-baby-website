<section class="flat-spacing-11">
    <div class="container">
        <div class="tw:flex tw:flex-wrap tw:items-center tw:justify-center tw:gap-12">
            @switch($transaction->status->value)
                @case(0)
                    <form class="tw:bg-white tw:max-w-md tw:w-fit tw:grid tw:grid-cols-1 tw:gap-y-5 tw:p-6 tw:shadow-md tw:rounded-md" wire:submit='saveImage'>
                        <div>
                            <p class="tw:text-center tw:font-bold tw:text-xl">آپلود تصویر فیش واریزی</p>
                            <hr class="tw:border-gray-400">
                            <div class="tw:grid tw:grid-cols-1 tw:gap-y-3">
                                <p>لطفا مبلغ <strong>{{ format_price($transaction->amount) }} </strong> به یکی از شماره کارت های <span><span class="tw:lg:hidden">زیر</span><span class="tw:hidden tw:lg:inline">روبرو</span></span> واریز فرمایید.</p>
                                <p class="tw:text-center tw:font-bold">سپس</p>
                                <p>فیش واریزی را از طریق دکمه "انتخاب فایل" ثبت کنید.</p>
                            </div>
                        </div>
                        @if ($image)
                            <div>
                                <img
                                    src="{{ $image->temporaryUrl() }}"
                                    alt="Image preview"
                                    style="h-32 w-auto"
                                >
                            </div>
                        @endif
                        <div x-data='{}' class="tw:flex tw:flex-col tw:gap-3 tw:items-center tw:justify-center">
                            <button 
                                type="button" 
                                x-on:click='document.getElementById("file")?.click()'
                                class="tf-btn w-100 btn-outline animate-hover-btn radius-3 justify-content-center"
                            >
                                {{ $image ? 'تغییر' : 'انتخاب' }} فایل
                            </button>
                            <p class="tw:text-sm">محدودیت ۲ مگابایت</p>
                            <input wire:model.live="image" id="file" accept="image/*" class="tw:hidden" type="file">
                            <x-error name='image'/>
                        </div>
                        @if ($image)
                            <div class="tw:flex tw:flex-col tw:gap-3 tw:items-center tw:justify-center">
                                <button type="submit" class="tf-btn w-100 btn-fill animate-hover-btn radius-3 justify-content-center">ارسال تصویر</button>
                            </div>
                        @endif
                        <div>
                            <hr class="tw:border-gray-400">
                            <p class="tw:text-center tw:font-bold">و یا</p>
                            <p>عکس فیش واریزی‌ خود را به همراه نام و نام خانوادگی به شماره <a href="tel:09155528922" dir="ltr" class="tw:underline tw:underline-offset-8 tw:text-sky-700">0915 552 8922</a> در ایتا، روبیکا، واتساپ یا تلگرام ارسال کنید تا سفارش داخل سایت تایید گردد.</p>
                        </div>
                    </form>
                    @break
                @case(1)
                    <p>جزئیات تراکنش ثبت شده است و به محض تایید کارشناسان وب سایت تراکنش شما تایید می شود.</p>
                    @break
                @default
            @endswitch
            <div class="tw:grid tw:grid-cols-1 tw:lg:grid-cols-1 tw:place-items-center tw:gap-4 tw:max-w-[60%]">
                @foreach ($cards as $item)
                    <div class="tw:aspect-video tw:h-54 tw:shadow-md tw:rounded-lg tw:p-4 tw:flex tw:flex-col tw:justify-between" style="background-color: {{ $item['bank']['bgColor'] }};color: {{ $item['bank']['textColor'] }};">
                        <div class="tw:flex tw:gap-3 tw:items-end tw:font-bold">
                            <img src="{{ $item['bank']['logo_url'] }}" class="tw:h-10 tw:w-auto">
                            <p class="tw:text-xl">بانک {{ $item['bank']['bankName'] }}</p>
                        </div>
                        <div dir="ltr" class="tw:flex tw:gap-3 tw:text-2xl tw:justify-center">
                            <button 
                                x-data="{text: '{{ $item['card_number'] }}', copied: false}"
                                x-on:click="
                                    navigator.clipboard.writeText(text);
                                    copied = true;
                                    setTimeout(() => copied = false, 1500);
                                "
                                type="button"
                                class="tw:text-sm tw:flex tw:items-center tw:gap-2"
                            >
                                <span x-text="copied ? 'کپی شد!' : 'کپی'"></span>
                                <svg xmlns="http://www.w3.org/2000/svg"
                                    width="18"
                                    height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <rect x="9" y="9" width="13" height="13" rx="2"/>
                                    <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                                </svg>
                            </button>
                            @foreach (str_split($item['card_number'], 4) as $x)
                                <span>{{ $x }}</span>
                            @endforeach
                        </div>
                        <p dir="ltr">{{ $item['card_name'] }}</p>
                    </div>
                @endforeach
            </div>
            {{-- <form class="tw:hidden tw:bg-white tw:max-w-md tw:w-fit tw:grid tw:grid-cols-1 tw:gap-y-5 tw:p-6 tw:shadow-md tw:rounded-md" wire:submit='submit'>
                <div>
                    <h5 class="tw:text-center">اطلاعات کارت به کارت</h5>
                    <hr class="tw:border-gray-400">
                </div>
                <div class="tw:flex tw:flex-col tw:gap-3 tw:items-center" x-data="{card: []}">
                    <label for="card-input-1">شماره کارتی که با آن واریز انجام دادید:</label>
                    <div dir="ltr" class="tw:flex tw:gap-2 tw:text-left">
                        <template x-for='i in 4'>
                            <div x-id="['card-input']">
                                <input 
                                    class="tw:text-lg tw:text-gray-900 tw:text-center" maxlength="4" type='text'
                                    :id="$id('card-input')"
                                    x-model='card[i-1]'
                                    x-on:keyup='function() {
                                    if ($el.value.length > 3) {
                                        document.getElementById("card-input-" + (i+1))?.focus()
                                        if (i == 4) $wire.cardNumber = card.filter(x => x).join("")
                                    }}()'
                                />
                            </div>
                        </template>
                    </div>
                    <x-error name='cardNumber'/>
                </div>
                <div class="tw:flex tw:flex-col tw:gap-3 tw:items-center">
                    <label for="refCode">شناسه پیگیری تراکنش</label>
                    <input dir="ltr" class="tw:text-left tw:text-lg tw:text-gray-900" type="text" id="refCode" wire:model='refCode'>
                </div>
                <div class="tw:flex tw:flex-col tw:gap-4 tw:items-center" x-data='{date: "{{ jalali(now())->format('Y-m-d') }}".split("-"), time: "{{ jalali(now())->format('H:i') }}".split(":")}'>
                    <label for="paymentDateTime">تاریخ تراکنش</label>
                    <div dir="ltr" class="tw:flex tw:text-lg tw:gap-2 tw:items-center tw:text-lg tw:text-gray-900">
                        <input class="tw:text-lg tw:w-24 tw:text-gray-900" type="number" x-model='date[0]' min="{{ jalali(now()->subYear())->format('Y') }}">
                        <span>/</span>
                        <input class="tw:text-lg tw:w-20 tw:text-gray-900" type="number" x-model='date[1]'>
                        <span>/</span>
                        <input class="tw:text-lg tw:w-20 tw:text-gray-900" type="number" x-model='date[2]'>
                    </div>
                    <div>
                        <label for="paymentDateTime">ساعت تراکنش</label>
                        <div><span>مثال 18:30</span></div>
                    </div>
                    <div dir="ltr" class="tw:flex tw:text-lg tw:gap-2 tw:items-center tw:text-lg tw:text-gray-900">
                        <input class="tw:text-lg tw:w-20 tw:text-gray-900" type="number" x-model='time[0]' min="0" max="24">
                        <span>:</span>
                        <input class="tw:text-lg tw:w-20 tw:text-gray-900" type="number" x-model='time[1]' min="0" max="59">
                    </div>
                </div>
                <div>
                    <button type="submit" class="tf-btn w-100 btn-fill animate-hover-btn radius-3 justify-content-center">ثبت تراکنش</button>
                </div>
            </form> --}}
        </div>
    </div>
</section>