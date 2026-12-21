<x-layouts.main :$title>
    {{-- <x-topbar /> --}}
    <x-header />
    <x-sections.slider />
    <x-sections.categories />
    <section class="flat-spacing-6">
        <div class="container" x-data="{loadMore: true}">
            <div class="flat-title mb_1 gap-14">
                <span class="title wow fadeInUp" data-wow-delay="0s">جدیدترین محصولات</span>
                <p class="sub-title wow fadeInUp" data-wow-delay="0s">محصولات جدید آپدیت شده با آخرین پست های صفحه اینستاگرام ما</p>
            </div>
            <livewire:new-arrivals-section wire:key='new-arrivals-section' lazy="on-load"/>
        </div>
    </section>
    @isset($categories[0])
        <x-category-products-row :category="$categories[0]" />
    @endisset
    <x-sections.brands :$brands/>
    @isset($categories[1])
        <x-category-products-row :category="$categories[1]" />
    @endisset
    <x-sections.sex :attribute="$attributes['sex']"/>
    @isset($categories[2])
        <x-category-products-row :category="$categories[2]" />
    @endisset
    <x-sections.colors :attribute="$attributes['color']"/>
</x-layouts.main>