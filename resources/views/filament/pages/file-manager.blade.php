<x-filament-panels::page>
    <div id="file-manager-app"></div>
    @push('scripts')
        @viteReactRefresh
        @vite(['resources/js/file-manager.jsx'])
    @endpush
</x-filament-panels::page>
