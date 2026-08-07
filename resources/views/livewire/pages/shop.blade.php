<section class="">
    @isset($topCategories)
        <div class="tw:flex tw:justify-center tw:items-center tw:flex-wrap tw:gap-4 tw:lg:mx-36 tw:-mt-12 tw:mb-5 tw:px-3">
            @foreach ($topCategories as $item)
                <a href="{{ route('categories.show', ['slug' => $item->slug]) }}" class="tw:flex tw:bg-white tw:rounded-md tw:shadow-sm tw:text-sm tw:items-center tw:justify-center tw:px-3 tw:py-2 tw:gap-3">
                    @if ($item->image)
                        <img width="30px" height="30px" src="{{ asset($item->image->url) }}" alt="">
                    @endif
                    <span>{{ $item->name }}</span>
                </a>
            @endforeach
        </div>
    @endisset
    <div class="container tw:py-6 tw:bg-white" x-data="{ open: false }">
        <div class="tf-shop-control grid-3 align-items-center">
            <div class="tw:md:block tw:hidden"></div>
            <div class="tf-control-filter tw:block tw:md:hidden">
                <button type="button" class="tf-btn-filter d-md-none mb-3"  x-on:click='open = true'>
                    <span class="icon icon-filter"></span><span class="text">@lang('Filter')</span>
                </button>
            </div>
            <ul class="tf-control-layout d-flex justify-content-center">
                <li class="tf-view-layout-switch sw-layout-2" data-value-grid="grid-2">
                    <div class="item"><span class="icon icon-grid-2"></span></div>
                </li>
                <li class="tf-view-layout-switch sw-layout-3" data-value-grid="grid-3">
                    <div class="item"><span class="icon icon-grid-3"></span></div>
                </li>
                <li class="tf-view-layout-switch sw-layout-4 active" data-value-grid="grid-4">
                    <div class="item"><span class="icon icon-grid-4"></span></div>
                </li>
                <li class="tf-view-layout-switch sw-layout-5" data-value-grid="grid-5">
                    <div class="item"><span class="icon icon-grid-5"></span></div>
                </li>
                <li class="tf-view-layout-switch sw-layout-6" data-value-grid="grid-6">
                    <div class="item"><span class="icon icon-grid-6"></span></div>
                </li>
            </ul>
            <div class="tf-control-sorting d-flex justify-content-end">
                <div class="tf-dropdown-sort" data-bs-toggle="dropdown">
                    <div class="btn-select">
                        <span class="text-sort-value">{{ $orderBy ? __($orderList[$orderBy]) : __('Featured') }}</span>
                        <span class="icon icon-arrow-down"></span>
                    </div>
                    <div class="dropdown-menu">
                        @foreach ($orderList as $key => $item)
                            <div @class(["select-item", "active" => $orderBy === $key || (is_null($orderBy) && $loop->first)]) wire:click.prevent="setOrderBy('{{ $key }}')" wire:key='{{ $key }}'> 
                                <span class="text-value-item tw:text-right tw:block tw:w-full">{{ $item }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="blog-sidebar-main p-0">
            <div 
                x-bind:class="open ? 'tw:translate-x-0' : 'tw:-translate-x-full tw:md:translate-x-0'"
                class="tw:fixed tw:h-full tw:overflow-y-auto tw:md:static tw:inset-y-0 tw:left-0 tw:z-[99999] tw:md:z-20 tw:w-70 tw:bg-white tw:shadow-lg tw:transform tw:transition-transform tw:duration-300 tw:md:translate-x-0 tw:md:shadow-none tw:md:w-fit tw:p-4 tw:rounded-r-xl"
            {{-- class=" filters-active tw:hidden tw:md:flex flex-shrink-0" --}}
            >
                <div class="tw:flex tw:md:hidden tw:items-center tw:justify-between tw:px-2 tw:py-4 tw:border-b-2 tw:border-gray-100 tw:mb-4">
                    <div class="filter-icon">
                        <span class="icon icon-filter"></span>
                        <span>@lang('Filter')</span>
                    </div>
                    <span class="icon-close icon-close-popup" x-on:click='open = false'></span>
                </div>
                @if (isset($showCategoryFilters) && $showCategoryFilters && $categories->count() > 0)
                    <div class="widget-facet wd-categories">
                        <div class="facet-title" data-bs-target="#categories" data-bs-toggle="collapse" aria-expanded="true"
                            aria-controls="categories">
                            <span>@lang('Product categories')</span>
                            <span class="icon icon-arrow-up"></span>
                        </div>
                        <div id="categories" class="collapse show">
                            <ul class="list-categoris current-scrollbar mb_36">
                                @foreach($categories as $category)
                                    <li class="tw:font-normal">
                                        <x-shop.category-filter-item :$category :level="0"/>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
                <div id="facet-filter-div" class="facet-filter-div">
                    <div class="widget-facet">
                        <div class="facet-title" data-bs-target="#availability" data-bs-toggle="collapse"
                            aria-expanded="true" aria-controls="availability">
                            <span>@lang('Availability')</span>
                            <span class="icon icon-arrow-up"></span>
                        </div>
                        <div id="availability" class="collapse show">
                            <ul class="tf-filter-group current-scrollbar mb_36">
                                <li class="list-item d-flex gap-12 align-items-center">
                                    <input wire:model.live='onlyInStock' type="checkbox" name="availability" class="tf-check" id="availability-1">
                                    <label for="availability-1" class="label">
                                        <span>@lang('In stock')</span>
                                    </label>
                                </li>
                            </ul>
                        </div>
                    </div>
                    @if ($brands->count() > 0)
                        <div class="widget-facet">
                            <div class="facet-title" data-bs-target="#brand" data-bs-toggle="collapse" aria-expanded="true"
                                aria-controls="brand">
                                <span>@lang('Brand')</span>
                                <span class="icon icon-arrow-up"></span>
                            </div>
                            <div id="brand" class="collapse show">
                                <ul class="tf-filter-group current-scrollbar mb_36">
                                    @foreach ($brands as $item)
                                        <li class="list-item d-flex gap-12 align-items-center">
                                            <input type="radio" name="brand" wire:model.live='brand' value="{{ $item->getKey() }}" class="tf-check" id="brand-{{ $item->getKey() }}">
                                            @if ($item->image)
                                                <img src="{{ asset($item->image->thumbnail_url) }}" height="30px" class="tw:w-auto tw:h-4">
                                            @endif
                                            <label @if($brand == $item->id) wire:click='unsetBrand' @endif for="brand-{{ $item->getKey() }}" class="label"><span>{{ $item->name }}</span>&nbsp;<span>({{ $item->results_count }})</span></label>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif
                    @foreach ($attributes as $attribute)
                        <x-shop.attribute-filters :$attribute :counts='$optionCounts'/>
                    @endforeach
                </div>
            </div>
            <div class="tw:w-full">
                @isset($products)
                    @if ($products->count() > 0)
                        <div class="grid-layout wrapper-shop" data-grid="grid-4">
                            @foreach ($products as $product)
                                <x-cards.product-card 
                                    wire:key='pr-result-{{ $product->id }}' 
                                    :$product 
                                    class="tw:bg-white! tw:p-2! tw:rounded-xl style-4 tw:flex-col"
                                />
                            @endforeach
                        </div>
                        @if($hasMorePages)
                            <div class="grid-layout wrapper-shop" x-data x-intersect="$wire.call('loadMore')" data-grid="grid-4">
                                @for ($i = 0; $i < 4; $i++)
                                    <div class="card-product tw:animate-fade">
                                        <div class="card-product-wrapper">
                                            <div class="tw:rounded-md tw:aspect-square tw:w-full tw:bg-gray-300">
                                                
                                            </div>
                                            <div class="card-product-info tw:px-2! tw:grow">
                                                <p class="link tw:bg-gray-300 tw:text-gray-300 tw:w-full tw:text-sm tw:md:text-base tw:mx-auto tw:font-normal">Loading title</p>
                                                <div class="tw:w-full tw:flex tw:flex-col tw:items-center tw:gap-3">
                                                    <p class="tw:bg-gray-300 tw:text-gray-300">{{ format_price(100_000) }}</p>
                                                    <p class="tw:bg-gray-300 tw:text-gray-300 tw:py-1 tw:px-3 tw:rounded-md">@lang("Add to cart")</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endfor
                            </div>
                        @endif
                    @else
                        <p class="tw:text-2xl tw:text-center tw:p-4">محصولی برای نمایش موجود نیست.</p>
                    @endif
                @endisset
            </div>
        </div>
    </div>
</section>