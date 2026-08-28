<section>
    <div class="container flat-spacing-1 pt_0">
        <div class="flat-title">
            <span class="title">نظرات کاربران</span>
        </div>
        <div class="tw:flex tw:flex-col tw:mt-4 tw:items-center tw:gap-4">
            @forelse ($reviews as $review)
                <div class="bg-white tw:rounded-lg tw:rounded-br-none tw:w-xl tw:max-w-full tw:shadow-md tw:py-3 tw:px-6 tw:flex tw:flex-col tw:gap-2">
                    <div class="tw:flex tw:items-center tw:justify-between">
                        <div>
                            <p class="tw:font-bold tw:text-lg tw:flex tw:gap-3 tw:items-center">
                                {{ $review->name }}
                                @if ($review->is_buyer)
                                    <span class="tw:py-1 tw:px-2 tw:bg-gray-100 tw:shadow-md tw:rounded-md">خریدار</span>
                                @endif
                            </p>
                        </div>
                        <div class="tw:flex tw:items-center tw:gap-2">
                            @for ($i = 0; $i < $review->rating; $i++)
                                <svg
                                    class="tw:size-6 tw:transition-colors tw:duration-150 tw:text-amber-400 tw:fill-amber-400"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.5"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"
                                    />
                                </svg>
                            @endfor
                            @if ($review->rating < 5)
                                @for ($i = 0; $i < 5 - $review->rating; $i++)
                                    <svg
                                        class="tw:size-6 tw:transition-colors tw:duration-150 tw:text-gray-300 tw:fill-transparent"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"
                                        />
                                    </svg>
                                @endfor
                            @endif
                        </div>
                    </div>
                    <hr class="tw:border-gray-400">
                    <p class="mt-2">{{ $review->comment }}</p>
                </div>
            @empty
            <p class="tw:text-center">هنوز نظری برای این محصول ثبت نشده است.</p>
            @endforelse
        </div>
        {{ $reviews->onEachSide(2)->links() }}
    </div>
    <div class="tw:mt-4">
        @guest
            <p class="tw:text-center tw:font-bold">برای نظر دادن باید وارد حساب کاربری شوید.</p>
        @endguest
        @auth
            <div>
            @if (is_null($reviewId))
                <form class="mw-705 mx-auto text-center form-contact tw:flex tw:flex-col tw:gap-4" id="contactform" wire:submit='sendReview'>
                    <h5>شما هم می‌توانید نظر دهید</h5>
                    @if ($isBuyer)
                        <p class="tw:text-gray-600">این محصول را خریده اید</p>
                    @endif
                    <div>
                        <fieldset class="w-100">
                            <input wire:model='form.name' class="tw:rounded-md tw:shadow-sm tw:text-gray-800 tw:text-base" type="text" name="name" id="name" required placeholder="نام *"/>
                        </fieldset>
                        <x-error name='form.name'/>
                    </div>
                    <div>
                        <textarea wire:model='form.comment' class="tw:rounded-md tw:shadow-sm tw:text-gray-800 tw:text-base" required placeholder="متن نظر خود را بنویسید" name="message" id="message" required cols="30" rows="10"></textarea>
                        <x-error name='form.comment'/>
                    </div>
                    @if($isBuyer)
                    <div class="tw:flex tw:flex-col tw:items-center tw:gap-3">
                        <h6>امتیاز خود را ثبت کنید</h6>
                        <x-error name='form.rating'/>
                        <div
                            x-data="{
                                rating: $wire.entangle('form.rating'),
                                hoverRating: 0
                            }"
                            class="tw:flex tw:items-center tw:gap-1"
                        >
                            <template x-for="star in 5" :key="star">
                                <button
                                    type="button"
                                    @click="rating = (rating === star ? 0 : star)"
                                    @mouseenter="hoverRating = star"
                                    @mouseleave="hoverRating = 0"
                                    class="tw:transition-colors tw:duration-150 tw:focus:outline-none"
                                    :aria-label="'Rate ' + star + ' out of ' + 5"
                                >
                                    <svg
                                        class="tw:size-8 tw:transition-colors tw:duration-150"
                                        :class="(hoverRating || rating) >= star ? 'tw:text-amber-400 tw:fill-amber-400' : 'tw:text-gray-300 tw:fill-transparent'"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"
                                        />
                                    </svg>
                                </button>
                            </template>

                            <span 
                                class="tw:ml-2 tw:text-sm tw:text-gray-500 tw:font-medium" 
                                x-text="rating > 0 ? rating + ' از ' + 5 : ''"
                            ></span>
                        </div>
                    </div>
                    @endif
                    <div class="send-wrap">
                        <button type="submit" class="tf-btn radius-3 btn-fill animate-hover-btn justify-content-center">ارسال نظر</button>
                    </div>
                </form>
            @else
                <p class="tw:text-center">نظر شما با موفقیت ثبت شد و پس از بررسی نمایش داده می شود.</p>
            @endif
            </div>
        @endauth
    </div>
</section>