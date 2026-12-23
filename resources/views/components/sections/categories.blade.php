<section class="tw:flex tw:justify-center tw:items-center tw:my-6">
    @php
        $config = \App\Models\Setting::getConfig('mainpage')['category_banners'] ?? null;
        $categories = collect([]);
        if ($config) {
            $ids = collect($config)->pluck('category_id')->toArray();
            if ($ids) {
                $categories = \Cache::rememberForever('category-banners', fn() => \App\Models\Category::whereIn('id', $ids)->get()); 
            }
        }
    @endphp
    @if ($config)
        <div class="tw:w-full tw:h-full tw:md:w-4/5 tw:overflow-hidden">
            <div class="masonry-layout tw:grid tw:grid-cols-2 tw:md:grid-cols-none tw:md:grid-flow-col tw:md:grid-rows-2 tw:md:h-[46rem]">
                @foreach ($config as $banner)
                    @php
                        $category = $categories->firstWhere('id', $banner['category_id']);
                        $image = $banner['banner'];
                    @endphp
                    @if ($category)
                        @unless ($loop->last)
                            <div class="collection-item hover-img wow fadeInUp" data-wow-delay=".1s">
                                <div class="collection-inner">
                                    <a href="{{ route('categories.show', ['slug' => $category->slug]) }}" class="collection-image img-style rounded-0 tw:h-fit tw:aspect-square tw:md:h-full">
                                        @if ($image)
                                            <img class="lazyload" data-src="{{ asset('storage/' . $image) }}" src="{{ asset('storage/' . $image) }}" alt="{{ $category->name }}">
                                        @endif
                                    </a>
                                    <div class="collection-content tw:w-full tw:flex tw:justify-center">
                                        <a href="{{ route('categories.show', ['slug' => $category->slug]) }}" class="tf-btn collection-title hover-icon tw:bg-white/60 tw:hover:bg-black tw:hover:text-white"><span>{{ $category->name }}</span><i class="icon icon-arrow1-top-left"></i></a>
                                    </div>
                                </div>
                            </div>
                        @else
                        <div class="tw:col-span-full tw:md:col-span-1 tw:md:row-span-full collection-item large hover-img wow fadeInUp" data-wow-delay="0s">
                            <div class="collection-inner">
                                <a href="{{ route('categories.show', ['slug' => $category->slug]) }}" class="collection-image img-style rounded-0 tw:h-fit tw:aspect-square tw:md:aspect-auto tw:md:h-full">
                                    @if ($image)
                                        <img class="lazyload" data-src="{{ asset('storage/' . $image) }}" src="{{ asset('storage/' . $image) }}" alt="{{ $category->name }}">
                                    @endif
                                </a>
                                <div class="collection-content tw:w-full tw:flex tw:justify-center">
                                    <a href="{{ route('categories.show', ['slug' => $category->slug]) }}" class="tf-btn collection-title hover-icon tw:bg-white/60 tw:hover:bg-black tw:hover:text-white"><span>{{ $category->name }}</span><i class="icon icon-arrow1-top-left"></i></a>
                                </div>
                            </div>
                        </div>
                        @endunless
                    @endif
                @endforeach
            </div>
        </div>
    @endif
</section>