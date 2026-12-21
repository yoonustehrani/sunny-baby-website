<div>
    <div class="grid-layout" data-grid="grid-4">
        @for ($i = 0; $i < 4; $i++)
            <x-skeleton.product-card-loading class="tw:bg-white tw:p-2 tw:rounded-lg" :key="$i"/>
        @endfor
    </div>
</div>