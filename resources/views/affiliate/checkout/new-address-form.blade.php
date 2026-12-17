@if (is_null($form->selectedAddress))
    <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/3">
        <div class="px-5 py-4 sm:px-6 sm:py-5 flex items-center justify-between">
            <h3 class="text-base font-medium text-gray-800 dark:text-white/90">
                @lang('New Address')
            </h3>
        </div>
        <div
            class="gap-y-6 gap-x-3 grid grid-cols-1 md:grid-cols-2 border-t border-gray-100 p-5 sm:p-6 dark:border-gray-800">
            <!-- Elements -->
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    نام و نام خانوادگی <span class="text-red-500">*</span>
                </label>
                <x-error name="form.fullname" />
                <input type="text" name="fullname" wire:model.live.debounce.300ms='form.fullname'
                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
            </div>

            <!-- Elements -->
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    شماره تلفن <span class="text-red-500">*</span>
                </label>
                <x-error name="form.phone_number" />
                <input type="text" placeholder="09XXXXXXXXX" name="phone_number"
                    wire:model.live.debounce.300ms='form.phone_number'
                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
            </div>
            <div>
                <livewire:affiliate.search-model-input required modelClass='\App\Models\Province' :value='$form->provinceId'
                    name='province' :label='__("Province")' />
                <x-error name='form.provinceId' />
            </div>
            @if ($form->provinceId)
                <div>
                    <livewire:affiliate.search-model-input required where="province_id='{{ $form->provinceId }}'"
                        modelClass='\App\Models\City' :value='$form->cityId' name='city' :label='__("City") . "/" . __("Town")' />
                    <x-error name='form.cityId' />
                </div>
            @else
                <div></div>
            @endif
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    @lang('Zip') (اختیاری)
                </label>
                <x-error name="form.zip" />
                <input type="text" placeholder="۱۰ رقمی" name="zip"
                    wire:model.live.debounce.300ms='form.zip'
                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30">
            </div>
            <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    @lang('Address') <span class="text-red-500">*</span>
                </label>
                <x-error name="form.address" />
                <textarea placeholder="آدرس دقیق و کامل" wire:model.live.debounce.300ms='form.address' type="text" rows="3"
                    class="dark:bg-dark-900 shadow-theme-xs focus:border-brand-300 focus:ring-brand-500/10 dark:focus:border-brand-800 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:ring-3 focus:outline-hidden dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30"></textarea>
            </div>
        </div>
    </div>
@endif