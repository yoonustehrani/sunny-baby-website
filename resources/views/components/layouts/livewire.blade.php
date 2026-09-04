<x-layouts.main :title="$title ?? config('app.name')">
    <x-header />
    <div class="tw:float-left tw:lg:float-none tw:w-full tw:py-3">
        <h1 class="tw:text-3xl text-center">{{ $title ?? config('app.name') }}</h1>
    </div>
    {{ $slot }}
</x-layouts.main>