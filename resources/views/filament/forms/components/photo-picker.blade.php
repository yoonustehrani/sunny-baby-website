<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div 
        x-data="photoPicker({ 
            statePath: $wire.$entangle('{{ $getStatePath() }}'), 
            isMultiple: {{ $field->isMultiple() ? 'true' : 'false' }} 
        })"
    >
        <!-- Button Trigger & Selection Preview Area -->
        <div class="flex flex-wrap gap-2 items-center">
            <template x-if="state">
                <div class="text-sm text-gray-500 flex w-full gap-3">
                    <template x-if="Array.isArray(state)">
                        <template x-for="photo in state" :key="photo.image.id">
                            @include('filament.forms.components.photo')
                        </template>
                    </template>
                    <template x-if="!Array.isArray(state)" x-init="photo = state">
                        @include('filament.forms.components.photo')
                    </template>
                </div>
            </template>
            <x-filament::button type="button" color="gray" x-on:click="isOpen = true">
                @lang('Choose Photo')
            </x-filament::button>
        </div>

        <!-- Main Media Browser Modal -->
        <div x-show="isOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/70" x-cloak x-on:click.self="isOpen = false">
            {{-- x-on:click.away.stop="isOpen = false" --}}
            <div class="fi-modal-window bg-white dark:bg-gray-900 ring-1 ring-gray-950/5 dark:ring-white/10 rounded-xl max-w-4xl w-full h-fit min-h-[50vh] max-h-[80vh] flex flex-col overflow-hidden shadow-xl p-6">
                
                <!-- FilePond Field Layout -->
                <div class="mb-4 dark-mode-filepond" x-init="initFilePond($el)" wire:ignore>
                    <input name="file" type="file" x-ref="pondInput" multiple />
                </div>

                <!-- Toolbar controls -->
                <div class="mb-4 flex items-center gap-3">
                    <div class="flex-1">
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" x-model="search" x-on:input.debounce.300ms="reset();fetchPhotos()" placeholder="جستجو..." />
                        </x-filament::input.wrapper>
                    </div>
                    <div class="w-48">
                        <x-filament::input.wrapper>
                            <x-filament::input.select x-model="sortBy" x-on:change="fetchPhotos()">
                                <option value="created_at">{{ "تاریخ آپلود" }}</option>
                                <option value="size">{{ "سایز فایل" }}</option>
                                <option value="filename">{{ "نام فایل" }}</option>
                                <option value="original_name">{{ "نام اولیه فایل" }}</option>
                                <option value="ext">{{ "فرمت" }}</option>
                                <option value="type">{{ "نوع فایل" }}</option>
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>
                    <x-filament::button type="button" color="gray" size="md" class="flex items-center justify-center !p-2" x-on:click="toggleSortOrder()">
                        <div class="flex items-center gap-2" x-show="sortOrder === 'asc'">
                            <svg class="size-5 text-gray-500 dark:text-gray-400"
                                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 4.5h14.25M3 9h9.75M3 13.5h5.25m5.25-.75L17.25 9m0 0L21 12.75M17.25 9v10.5" />
                            </svg>
                            <span>{{ 'صعودی' }}</span>
                        </div>
                        <!-- Arrow pointing DOWN for DESC -->
                        <div class="flex items-center gap-2" x-show="sortOrder === 'desc'">
                            <svg class="size-5 text-gray-500 dark:text-gray-400"
                                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
                                x-cloak>
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M3 4.5h14.25M3 9h9.75M3 13.5h9.75m4.5-4.5v10.5m0 0l-3.75-3.75M17.25 19.5l3.75-3.75" />
                            </svg>
                            <span>{{ 'نــزولـــــی' }}</span>
                        </div>
                    </x-filament::button>
                </div>

                <!-- Media Display Grid Loop -->
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 gap-2 overflow-y-auto p-3">
                    <template x-for="photo in photos" :key="photo.id">
                        <div 
                            class="photo-picker-item"
                            :class="isSelected(photo.id) ? 'border-amber-500 hover:border-red-500/60' : 'border-transparent hover:border-amber-400/30'"
                            x-on:click="selectPhoto(photo)" {{-- Pass entire photo object here --}}
                        >
                            <div class="relative w-full h-full overflow-hidden rounded-sm flex items-center justify-center">
                                <img :src="photo.thumbnail_url" class="h-full w-full object-cover" />
                                <template x-if='isSelected(photo.id)'>
                                    <div class="opacity-0 group-hover:opacity-100 transition-opacity duration-200 bg-red-500 absolute rounded-md size-12 grid place-content-center text-lg text-white">X</div>
                                </template>
                            </div>

                            <div class="w-full mt-1 px-1 py-0.5 bg-black/5 dark:bg-white/5 rounded-sm truncate text-left">
                                <span class="text-[11px] font-medium text-gray-700 dark:text-gray-300 block truncate" :title="photo.filename" x-text="photo.filename"></span>
                            </div>
                        </div>
                    </template>
                </div>
                <template x-if='photos.length < 1'>
                    <div class="col-span-full">
                        <p class="w-full p-2 text-2xl text-center">@lang('No file found. Try Uploading a new file to begin with.')</p>
                    </div>
                </template>
                <template x-if='photos.length > 1 && nextPageParams !== null'>
                    <div class="col-span-full p-3 flex items-center justify-center my-3">
                        <button x-on:click='fetchPhotos' type="button" class="p-2 border dark:border-white/50 rounded-md">بارگذاری بیشتر</button>
                        {{-- <p class="w-full p-2 text-2xl text-center">@lang('No file found. Try Uploading a new file to begin with.')</p> --}}
                    </div>
                </template>
                <div class="mt-4 flex-1 flex items-end justify-end">
                    <x-filament::button class="h-fit" type="button" x-on:click="isOpen = false">بستن</x-filament::button>
                </div>
            </div>
        </div>

        <!-- NEW: Secondary Metadata Modal Overlay -->
        <div x-show="isMetaOpen" class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/60" x-cloak x-on:click.self="isMetaOpen = false">
            {{-- x-on:click.away.stop="isMetaOpen = false" --}}
            <div class="fi-modal-window bg-white dark:bg-gray-900 ring-1 ring-gray-950/5 dark:ring-white/10 rounded-xl max-w-md w-full flex flex-col overflow-hidden shadow-2xl p-6">
                
                <h3 class="text-base font-semibold text-gray-900 dark:text-white mb-4">مقادیر متادیتای تصویر</h3>
                
                <div class="space-y-4 flex-1">
                    <!-- Alt Text Field -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">@lang('Alt text')</label>
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" x-model="metaAlt" :placeholder="__('Describe the visual content')" />
                        </x-filament::input.wrapper>
                    </div>

                    <!-- Title Attribute Field -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">@lang('Title attribute')</label>
                        <x-filament::input.wrapper>
                            {{-- <textarea 
                                rows="3" 
                                x-model="metaTitle" 
                                placeholder="Hover descriptive tooltip text..." 
                                class="block w-full border-none bg-transparent px-3 py-1.5 text-sm text-gray-950 dark:text-white focus:ring-0 placeholder:text-gray-400 dark:placeholder:text-gray-500"
                            ></textarea> --}}
                            <x-filament::input type="textarea" rows="3" x-model="metaTitle" :placeholder="__('Hover descriptive tooltip text')" />
                        </x-filament::input.wrapper>
                    </div>
                </div>

                <!-- Actions Controls Form Footer -->
                <div class="mt-6 flex justify-end gap-3">
                    <template x-if="activePhoto && isSelected(activePhoto.id)">
                        <x-filament::button type="button" color="danger" x-on:click="removeState(activePhoto.id)">
                            @lang('Delete')
                        </x-filament::button>  
                    </template>
                    <x-filament::button type="button" color="gray" x-on:click="isMetaOpen = false">
                        @lang('Cancel')
                    </x-filament::button>
                    <x-filament::button type="button" color="amber" x-on:click="saveMetaData()">
                        @lang('Save & Apply')
                    </x-filament::button>
                </div>
            </div>
        </div>

    </div>
</x-dynamic-component>