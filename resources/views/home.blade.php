<x-layouts.main :$title>
    {{-- <x-topbar /> --}}
    <x-header />
    <x-sections.slider />
    <x-sections.categories />
    <livewire:new-arrivals-section wire:key='new-arrivals-section' lazy/>
    <livewire:category-products-row wire:key='categories-section-1' :category="$categories[0]" lazy/>
    <x-sections.brands :$brands/>
    <livewire:category-products-row wire:key='categories-section-2' :category="$categories[1]" lazy/>
    <x-sections.sex :attribute="$attributes['sex']"/>
    <livewire:category-products-row wire:key='categories-section-3' :category="$categories[2]" lazy/>
    <x-sections.colors :attribute="$attributes['color']"/>
</x-layouts.main>