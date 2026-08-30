<?php

namespace App\Filament\Resources\Products\Widgets\General;

use App\Filament\Resources\Products\Widgets\General\CategoryChart;
use Illuminate\Support\Collection;
use Override;

class NumberOfOrdersChart extends CategoryChart
{
    protected ?string $heading = 'تعداد سفارش ها در این بازه زمانی';
    
    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '200px';

    public static string $defaultDatasetLabel = 'تعداد سفارش';

    protected static function calculateData(Collection $array)
    {
        return $array->groupBy('order_id')->count();
    }

    protected function getType(): string
    {
        return 'line';
    }
}
