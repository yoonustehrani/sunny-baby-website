<?php

namespace App\Filament\Resources\Orders\Widgets;

use Filament\Widgets\ChartWidget;

class OrdersRevenueChart extends ChartWidget
{
    use CalculatesChartData;

    public string $targetKey = 'total';
    public string $itemLabel = 'فروش';

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'نمودار درآمدی';

    protected ?string $maxHeight = '300px';


    protected function getType(): string
    {
        return 'line';
    }
}
