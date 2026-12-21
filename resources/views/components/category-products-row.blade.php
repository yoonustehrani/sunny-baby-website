@props(['category'])
<div class="tw:w-full">
    <section class="flat-spacing-6 pt_0">
        <div class="container">
            <div class="flat-title wow fadeInUp" data-wow-delay="0s">
                <span class="title">{{ $category->name }}</span>
                {{-- @if ($hasProducts)
                    <div class="d-flex gap-16 align-items-center">
                        <div class="nav-sw-arrow nav-next-slider nav-next-product"><span class="icon icon-arrow1-right"></span></div>
                        <a href="{{ route('categories.show', ['slug' => $category->slug]) }}" class="tf-btn btn-line fs-12 fw-6">@lang('VIEW ALL')</a>
                        <div class="nav-sw-arrow nav-prev-slider nav-prev-product"><span class="icon icon-arrow1-left"></span></div>
                    </div>
                @endif --}}
            </div>
            <livewire:category-products-row wire:key='categories-section-{{ $category->getKey() }}' :$category lazy/>
        </div>
    </section>
</div>