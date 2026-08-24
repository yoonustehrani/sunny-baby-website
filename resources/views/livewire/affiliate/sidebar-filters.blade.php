<div x-show="displayFilters" @click.outside="displayFilters = false"
    class="absolute h-full! overflow-y-auto inset-y-0 right-0 z-99998 w-4/5 md:w-4/10 bg-white dark:bg-gray-800 shadow-lg transform transition-transform duration-300 p-4 rounded-r-xl dark:text-white/90">
    <div class="flex items-center justify-between px-2 py-4 border-b-2 border-gray-100 dark:border-gray-700 mb-4">
        <div class="filter-icon">
            <span class="icon icon-filter"></span>
            <span>@lang('Filter')</span>
        </div>
        <span x-on:click='displayFilters = false' class="cursor-pointer">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="bi bi-x"
                viewBox="0 0 16 16">
                <path
                    d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708" />
            </svg>
        </span>
    </div>
    <div class="widget-facet wd-categories mb-3">
        <div class="facet-title" data-bs-target="#categories" data-bs-toggle="collapse" aria-expanded="true"
            aria-controls="categories">
            <span class="text-2xl font-bold">@lang('Product categories')</span>
            <span class="icon icon-arrow-up"></span>
        </div>
        <div id="categories" class="show my-3">
            <ul class="list-categoris current-scrollbar mb_36 space-y-3">
                @foreach($categories as $category)
                <li class="font-normal">
                    <x-affiliate.category-filter-item :$category :level="0" />
                </li>
                @endforeach
            </ul>
        </div>
    </div>
    <div id="facet-filter-div" class="facet-filter-div">
        {{-- <div class="widget-facet">
            <div class="facet-title" data-bs-target="#availability" data-bs-toggle="collapse" aria-expanded="true"
                aria-controls="availability">
                <span>@lang('Availability')</span>
                <span class="icon icon-arrow-up"></span>
            </div>
            <div id="availability" class="show">
                <ul class="tf-filter-group current-scrollbar mb_36">
                    <li class="list-item d-flex gap-12 align-items-center">
                        <input wire:model.live='onlyInStock' type="checkbox" name="availability" class="tf-check"
                            id="availability-1">
                        <label for="availability-1" class="label">
                            <span>@lang('In stock')</span>
                        </label>
                    </li>
                </ul>
            </div>
        </div> --}}
        {{-- <div class="widget-facet">
            <div class="facet-title" data-bs-target="#brand" data-bs-toggle="collapse" aria-expanded="true"
                aria-controls="brand">
                <span>@lang('Brand')</span>
                <span class="icon icon-arrow-up"></span>
            </div>
            <div id="brand" class="show">
                <ul class="tf-filter-group current-scrollbar mb_36">
                    @foreach ($brands as $item)
                    <li class="list-item d-flex gap-12 align-items-center">
                        <input type="radio" name="brand" wire:model.live='brand' value="{{ $item->getKey() }}"
                            class="tf-check" id="brand-{{ $item->getKey() }}">
                        @if ($item->image)
                        <img src="{{ asset($item->image->thumbnail_url) }}" height="30px" class="w-auto h-4">
                        @endif
                        <label @if($brand==$item->id) wire:click='unsetBrand' @endif for="brand-{{ $item->getKey() }}"
                            class="label"><span>{{ $item->name }}</span>&nbsp;<span>({{ $item->results_count
                                }})</span></label>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div> --}}
        @foreach ($features as $attribute)
        <x-affiliate.attribute-filters :$attribute :counts='$variableCounts' />
        @endforeach
    </div>
</div>