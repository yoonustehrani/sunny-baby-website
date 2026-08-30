<?php

namespace App\Filament\Resources\Products\Widgets\General;

use App\Filament\Resources\Products\Widgets\General\CategoryChart;
use Illuminate\Support\Collection;

class RevenueOfOrdersChart extends CategoryChart
{
    protected ?string $heading = 'فروش در این بازه زمانی';
    
    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '200px';

    public static string $defaultDatasetLabel = 'مجموع فروش';

    protected static function calculateData(Collection $array)
    {
        return $array->sum('total');
    }

    protected function getType(): string
    {
        return 'line';
    }
}
