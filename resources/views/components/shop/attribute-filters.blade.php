<div class="widget-facet">
    <div class="facet-title" data-bs-target="#attr-filter-{{ md5($attribute->label) }}" data-bs-toggle="collapse" aria-expanded="true"
        aria-controls="color">
        <span>{{ $attribute->label }}</span>
        <span class="icon icon-arrow-up"></span>
    </div>
    @if ($attribute->variables->count())
        <div id="attr-filter-{{ md5($attribute->label) }}" class="collapse show">
            <ul class="tf-filter-group filter-color current-scrollbar mb_36">
                @foreach ($attribute->variables as $option)
                    <li class="list-item">
                        <label for="attr-op-{{ $option->id }}" class="label d-flex align-items-center tw:gap-2">
                        @switch($attribute->option_content_type)
                            @case(App\Enums\OptionContentType::COLOR)
                                <input @checked($this->isFilterSelected($attribute->id, $option->id)) wire:change.live='toggleFilter({{ $attribute->id }}, {{ $option->id }})' type="checkbox" name="{{ $attribute->id }}" class="tf-check" id="attr-op-{{ $option->id }}">
                                <div class="tw:size-8 tw:rounded-full tw:border tw:border-black/10" style="background-color: {{ $option->content }};"></div>
                                @break
                            @case(App\Enums\OptionContentType::IMAGE)
                                <input @checked($this->isFilterSelected($attribute->id, $option->id)) wire:change.live='toggleFilter({{ $attribute->id }}, {{ $option->id }})' type="checkbox" name="{{ $attribute->id }}" class="tf-check" id="attr-op-{{ $option->id }}">
                                <img height="40" width="40" src="{{ asset($option->content) }}" alt="{{ $attribute->label }} - {{ $option->label }}">
                                @break
                            @default
                                <input @checked($this->isFilterSelected($attribute->id, $option->id)) wire:change.live='toggleFilter({{ $attribute->id }}, {{ $option->id }})' type="checkbox" name="{{ $attribute->id }}" class="tf-check" id="attr-op-{{ $option->id }}">
                        @endswitch
                        <span @class(['tw:text-primary' => $this->isFilterSelected($attribute->id, $option->id)])>{{ $option->label }}&nbsp;<span>({{ $counts[$option->id] }})</span></span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</div>