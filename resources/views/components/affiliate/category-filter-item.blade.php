@props(['level', 'category'])
<div @if($category->children->count() > 0) x-data='{collapsed: true}' @endif>
    <div class="flex gap-3">
        <label 
            class="flex gap-2 cursor-pointer items-center text-sm font-medium text-gray-700 select-none dark:text-gray-400"
            for="cat-filter-{{ $category->id }}"
            wire:loading.attr="disabled">
            @for ($i = 0; $i < $level; $i++)
                {{ "-" }}
            @endfor
            <div class="relative">
                <input type="checkbox"
                    wire:model.live="cats"
                    value="{{ $category->id }}"
                    class="sr-only"
                    id="cat-filter-{{ $category->id }}">
                    {{-- @if ()
                        <span>1</span>
                    @else 
                        <span>0</span>
                    @endif --}}
                    <div 
                    @class([
                        "hover:border-brand-500 dark:hover:border-brand-500 mr-3 flex h-5 w-5 items-center justify-center rounded-md border-[1.25px] border-brand-500 bg-brand-500",
                        'border-brand-500 bg-brand-500' => $this->isCategorySelected($category->id),
                        'bg-transparent border-gray-300 dark:border-gray-700' => !$this->isCategorySelected($category->id),
                    ])>
                        <span @class([
                            'opacity-0' => !$this->isCategorySelected($category->id),
                        ])>
                            <svg width="14" height="14" viewBox="0 0 14 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M11.6666 3.5L5.24992 9.91667L2.33325 7" stroke="white" stroke-width="1.94437" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </span>
                    </div>
            </div>
            <span class="text-white">{{ $category->name }} ({{ $category->results_count }}) <span wire:loading> ...</span></span>
        </label>
        @if ($category->children->count() > 0)
            <svg 
                x-on:click='collapsed = !collapsed'
                class="mx-3 py-1 px-2 box-content cursor-pointer"
                xmlns="http://www.w3.org/2000/svg"
                width="24"
                height="24"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                stroke-linecap="round"
                stroke-linejoin="round">
                <path x-cloak x-show='!collapsed' d="m6 9 6 6 6-6"/>
                <path x-cloak x-show='collapsed' d="m18 15-6-6-6 6"/>
            </svg>
        @endif
    </div>
    @if($category->children->count() > 0)
        <ul x-clock x-show="!collapsed" class="ml-4 border-l border-gray-300 pl-3 space-y-3">
            @foreach($category->children as $child)
                <li>
                    <x-affiliate.category-filter-item :category='$child' :level="$level + 1"/>
                </li>
            @endforeach
        </ul>
    @endif
</div>