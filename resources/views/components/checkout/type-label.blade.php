@props(['type', 'current', 'title', 'subtitle', 'tag', 'icon'])
@php
    $checked = $current === $type;
    $id = str_replace('\\', '-', $type->name);
@endphp

<label
    for="{{ $id }}"
    @class([
        'tw:group tw:relative tw:flex tw:flex-col tw:justify-between tw:p-5 tw:rounded-2xl tw:cursor-pointer tw:transition-all tw:focus-within:ring-4 tw:focus-within:ring-olive-500/20',
        'tw:border-2 tw:border-olive-600 tw:bg-olive-50/40 tw:hover:bg-olive-50/60' => $checked,
        'tw:border tw:border-gray-200 tw:bg-white tw:hover:border-olive-300 tw:hover:bg-gray-50/60' => ! $checked,
    ])
>
    <input
        type="radio"
        id="{{ $id }}"
        wire:model.live="form.checkout_type"
        value="{{ $type->value }}"
        @checked($checked)
        class="tw:peer tw:sr-only"
    />

    <!-- Top Floating Pill -->
    @if ($checked)
        <span class="tw:absolute tw:-top-3 tw:right-5 tw:px-3 tw:py-0.5 tw:text-xs tw:font-semibold tw:text-white tw:bg-olive-600 tw:rounded-full tw:shadow-xs">
            انتخاب شده
        </span>
    @endif

    <div>
        <!-- Top Row: Radio Indicator, Icon, and Tag -->
        <div class="tw:flex tw:items-center tw:justify-between tw:gap-2 tw:mb-4 tw:pt-1">
            <div class="tw:flex tw:items-center tw:gap-2.5">
                <!-- Custom Radio Circle -->
                <span @class([
                    'tw:flex tw:items-center tw:justify-center tw:w-5 tw:h-5 tw:rounded-full tw:border-2 tw:bg-white tw:transition-colors',
                    'tw:border-olive-600' => $checked,
                    'tw:border-gray-300 tw:group-hover:border-olive-400' => ! $checked,
                ])>
                    <span @class([
                        'tw:w-2.5 tw:h-2.5 tw:rounded-full tw:transition-colors',
                        'tw:bg-olive-600' => $checked,
                        'tw:bg-transparent' => ! $checked,
                    ])></span>
                </span>

                <!-- Box Icon -->
                <span @class([
                    'tw:flex tw:items-center tw:justify-center tw:w-9 tw:h-9 tw:rounded-xl tw:transition-colors',
                    'tw:bg-olive-100 tw:text-olive-600' => $checked,
                    'tw:bg-gray-100 tw:text-gray-600 tw:group-hover:bg-olive-50 tw:group-hover:text-olive-600' => ! $checked,
                ])>
                    <x-dynamic-component :component="$icon" class="tw:w-5 tw:h-5" />
                </span>
            </div>

            <span @class([
                'tw:px-2.5 tw:py-1 tw:text-xs tw:font-medium tw:rounded-full tw:transition-colors',
                'tw:text-olive-700 tw:bg-olive-100/80' => $checked,
                'tw:text-gray-600 tw:bg-gray-100' => ! $checked,
            ])>
                {{ $tag }}
            </span>
        </div>

        <!-- Title & Description -->
        <h3 @class([
            'tw:text-base tw:font-bold tw:mb-1.5 tw:transition-colors',
            'tw:text-olive-950' => $checked,
            'tw:text-gray-900' => ! $checked,
        ])>
            {{ $title }}
        </h3>
        <p @class([
            'tw:text-xs tw:leading-relaxed tw:transition-colors tw:font-normal',
            'tw:text-gray-600' => $checked,
            'tw:text-gray-500' => ! $checked,
        ])>
            {{ $subtitle }}
        </p>
    </div>
</label>