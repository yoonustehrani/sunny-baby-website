<label for="{{ str_replace('\\', '-', $key) }}" wire:key='{{ $key }}' class="fieldset-radio tw:items-center! tw:justify-between!">
    <div class="tw:flex tw:flex-col tw:gap-2">
        <div class="tw:flex tw:gap-2 tw:items-center">
            <input type="radio" value="{{ $key }}" wire:model='form.payment_gateway' name='payment_gateway' id="{{ str_replace('\\', '-', $key) }}" class="tf-check">
            <p class="tw:text-lg tw:font-bold">
                <span>{{ $gateway->getName() }}</span>
            </p>
        </div>
        @if ($gateway->getDescription())
            <p class="tw:text-sm tw:font-normal tw:w-full tw:text-gray-500">{{ $gateway->getDescription() }}</p>
        @endif
    </div>
    @if ($gateway->getLogoUrl())
        <img src="{{ asset($gateway->getLogoUrl()) }}" class="tw:h-8 tw:w-auto">
    @endif
</label>