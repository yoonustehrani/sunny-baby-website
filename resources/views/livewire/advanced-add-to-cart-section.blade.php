<div>
    @if ($product->isVariable())
        <div class="tf-product-info-variant-picker tw:mb-6">
            @foreach ($features as $attr)
                <div>
                    <p class="tw:font-bold tw:mb-3 tw:relative tw:w-fit">
                        {{ $attr->feature->label }} <span class="tw:absolute tw:-top-2 tw:-left-4 tw:text-red-500">*</span>
                    </p>
                    <div class="variant-picker-values">
                        @if ($attr->feature->isColor())
                            <div class="tw:flex tw:flex-wrap tw:gap-2">
                                @foreach ($attr->variables as $option)
                                    @php
                                        $disabled = !in_array($option->id, $enabled_variables);
                                    @endphp
                                    <div>
                                        <input class="tw:hidden" @disabled($disabled) wire:model.live='selectedOptions.{{ $attr->feature_id }}' id="attr-option-{{ $option->id }}" type="radio" name="attr-{{ $attr->feature_id }}" value="{{ $option->id }}">
                                        <label 
                                            for="attr-option-{{ $option->id }}"
                                            data-value="{{ $option->label }}"
                                            @class([
                                                "tw:font-normal tw:border tw:duration-300 tw:border-black/10 tw:py-2 tw:px-3 tw:rounded-md tw:flex tw:items-center tw:gap-3 tw:justify-between",
                                                'tw:border-black/80 tw:bg-white' => $selectedOptions[$attr->feature_id] == $option->id,
                                                'tw:cursor-not-allowed tw:text-gray-300 tw:line-through' => $disabled,
                                                'tw:cursor-pointer tw:hover:border-black/40' => !$disabled
                                            ])
                                            @if($selectedOptions[$attr->feature_id] == $option->id)
                                                wire:click='setOptionAsNull({{ $attr->feature_id }})'
                                            @endif
                                        >
                                            <span class="tw:size-5 tw:rounded-full tw:border tw:border-gray-300 tw:relative tw:flex tw:items-center tw:justify-center" style="background-color: {{ $option->content }};"></span>
                                            <span>{{ $option->label }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        @else
                        <div class="tw:relative tw:w-fit tw:flex tw:items-center">
                            <select class="tw:appearance-none tw:pl-10 tw:pr-3 tw:py-2 tw:border tw:border-gray-300 tw:bg-white" wire:model.live='selectedOptions.{{ $attr->feature_id }}'>
                                <option value="">انتخاب کنید</option>
                                @foreach ($attr->variables as $option)
                                    <option @disabled(!in_array($option->id, $enabled_variables)) value="{{ $option->id }}">
                                        {{ $option->label }} {{ !in_array($option->id, $enabled_variables) ? '(غیرفعال)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="tw:pointer-events-none tw:absolute tw:left-3 tw:flex items-center">
                                <svg class="tw:size-5 text-gray-500" fill="currentColor" viewBox="0 0 20 20">
                                 <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    @if (!$product->isVariable() || !is_null($variant))
    <div class="tf-product-info-quantity tw:my-4">
        <p>
            @if ($product->isVariable())
                @if (!is_null($variant))
                    @lang('Stock'):
                    <span class="tw:py-1 tw:px-2 tw:rounded-md tw:bg-gray-200">{{ $variant->available_stock }}</span>
                @endif
            @else
                @lang('Stock'):
                <span class="tw:py-1 tw:px-2 tw:rounded-md tw:bg-gray-200">{{ $product->available_stock }}</span>
            @endif
        </p>
    </div>
    @endif
    {{-- <div class="tf-product-info-buy-button">
        <div class="tw:w-full tw:py-3 tw:flex tw:gap-3">
            <a href="javascript:void(0);" class="tf-product-btn-wishlist hover-tooltip box-icon bg_white wishlist btn-icon-action">
                <span class="icon icon-heart"></span>
                <span class="tooltip">@lang("Add to Wishlist")</span>
                <span class="icon icon-delete"></span>
            </a>
            <a href="product-detail.html#compare" data-bs-toggle="offcanvas" aria-controls="offcanvasLeft" class="tf-product-btn-wishlist hover-tooltip box-icon bg_white compare btn-icon-action">
                <span class="icon icon-compare"></span>
                <span class="tooltip">@lang("Add to Compare")</span>
                <span class="icon icon-check"></span>
            </a>
        </div>
    </div> --}}
    {{-- Bottom add to cart --}}
    <div class="tf-sticky-btn-atc tw:w-full tw:right-0">
        <div class="container">
            <div class="tf-height-observer w-100 d-flex align-items-center">
                <div class="tf-sticky-atc-product d-flex align-items-center">
                    @isset ($product->cover_images[0])
                        <div class="tf-sticky-atc-img">
                            <img class="lazyloaded" data-src="{{ asset($product->cover_images[0]->file->url) }}" alt="" src="{{ asset($product->cover_images[0]->file->thumbnail_url) }}">
                        </div>
                    @endisset
                    <div class="tf-sticky-atc-title fw-5 d-xl-block d-none">{{ $product->title }}</div>
                </div>
                <div class="tf-sticky-atc-infos">
                    <form class="tw:flex tw:items-center tw:gap-6">
                        {{-- @if ($product->type === App\Enums\ProductType::VARIABLE)
                        <div class="tf-sticky-atc-variant-price text-center">
                            <select wire:model.live='selectedVariant' class="tf-select tw:text-gray-700">
                                <option value="" disabled selected>انتخاب کنید</option>
                                @foreach ($product->variants as $variant)
                                    <option value="{{ $variant->id }}">{{ $variant->variant_title }} - {{ format_price($variant->real_price) }}</option>
                                @endforeach
                            </select>
                        </div>
                        @else
                        
                        @endif --}}
                        <div class="tf-sticky-atc-btns tw:flex-wrap tw:lg:flex-nowrap tw:items-center tw:justify-between">
                            @if (! $product->isVariable() || !is_null($variant))
                                <div class="tf-product-info-quantity">
                                    <div class="wg-quantity">
                                        <span class="btn-quantity" wire:click='decrement'>-</span>
                                        <input type="text" name="number" wire:model='n'>
                                        <span class="btn-quantity" wire:click='increment'>+</span>
                                    </div>
                                </div>
                            @endif
                            <p class="tw:lg:hidden">
                                @if ($product->isVariable())
                                    @if (!is_null($variant))
                                        @lang('Stock'):
                                        <span class="tw:py-1 tw:px-2 tw:rounded-md tw:bg-gray-200">{{ $variant->available_stock }}</span>
                                    @endif
                                @else
                                    @lang('Stock'):
                                    <span class="tw:py-1 tw:px-2 tw:rounded-md tw:bg-gray-200">{{ $product->available_stock }}</span>
                                @endif
                            </p>
                            <div class="tw:w-full">
                                @if ($product->isVariable())
                                    <x-buttons.add-to-cart :$n class='tw:w-full! tw:lg:w-fit!' :product='$variant' :disabled='is_null($variant) || $variant->available_stock == 0'/>
                                @else
                                    <x-buttons.add-to-cart :$n :$product />
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    {{-- END --}}
</div>
