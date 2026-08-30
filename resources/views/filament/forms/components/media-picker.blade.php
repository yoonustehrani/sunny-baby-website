@php
    $key = $getKey();
@endphp
<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        {{-- x-data="mediaPicker({
            state: $wire.$entangle(@js($getStatePath())),
            maxItems: {{ $getMaxItems() }},
        })" --}}
        class="space-y-2"
    >
        @php
            $state = $getState();
        @endphp
        {{-- Selected Previews --}}
        {{-- <div class="flex flex-wrap gap-2">
            <template x-for="id in mediaPickerState" :key="id">
                <div class="w-20 h-20 relative">
                    <img
                        :src="getThumbnailUrl(id)"
                        class="w-full h-full object-cover rounded"
                    >
                    <button
                        type="button"
                        class="absolute -top-1 -right-1 text-white bg-red-500 rounded-full p-1"
                        @click="remove(id)"
                    >✕</button>
                </div>
            </template>
        </div> --}}
        {{-- Action Buttons --}}
        {{-- <div class="flex gap-2">
            <x-filament::button
                size="sm"
                color="danger"
                type="button"
                x-show="mediaPickerState.length"
                @click="clear()"
            >Clear all</x-filament::button>
        </div> --}}

        {{-- Modal --}}
        <div class="flex items-center justify-center">
            <div class="bg-gray-900 w-11/12 max-w-4xl p-4 rounded shadow">
                <div class="grid grid-cols-6 gap-2 mt-4 overflow-auto max-h-[60vh]">
                    @foreach ($getFiles() as $file)
                        <div
                            wire:key="{{ $file->id }}"
                            id="{{ $file->id }}"
                            x-on:click="$wire.callSchemaComponentMethod(
                                @js($key),
                                'toggle',
                                { mediaId: {{ $file->id }}},
                            )"
                            @class(["cursor-pointer border p-1", 'border-blue-500' => $state === $file->id])
                            {{-- :class="{: mediaPickerState.includes(item.id)}" --}}
                            {{-- @click="toggle(item.id)" --}}
                        >
                            <img src="{{ $file->thumbnail_url }}" class="w-full object-cover">
                        </div>
                    @endforeach
                    {{-- <template x-for="item in mediaItems" :key="item.id">
                        
                    </template> --}}
                </div>
            </div>
        </div>
    </div>
</x-dynamic-component>
{{-- @script --}}
    {{-- <script>
        function mediaPicker({ state, maxItems }) {
        return {
            isOpen: false,
            mediaPickerState: state ?? [],
            mediaItems: [],

            init() {
                console.log('hello')
            },

            open() {
                this.isOpen = true;
                this.loadMedia();
            },

            close() {
                this.isOpen = false;
            },

            loadMedia() {
                fetch('/api/media-library')
                    .then(res => res.json())
                    .then(data => this.mediaItems = data);
            },

            getThumbnailUrl(id) {
                return `/media/thumbnail/${id}`;
            },

            toggle(id) {
                if (this.mediaPickerState.includes(id)) {
                    this.mediaPickerState = this.mediaPickerState.filter(i => i !== id);
                } else {
                    if (maxItems === 1) {
                    this.mediaPickerState = [id];
                    } else {
                    this.mediaPickerState.push(id);
                    }
                }
            },

            remove(id) {
                this.mediaPickerState = this.mediaPickerState.filter(i => i !== id);
            },

            clear() {
                this.mediaPickerState = [];
            },

            confirm() {
                this.close();
            },
        }
        }
    </script> --}}
{{-- @endscript --}}
