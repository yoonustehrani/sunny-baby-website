<?php

namespace App\Filament\Resources\Orders\Widgets;

use Filament\Widgets\ChartWidget;

class OrdersNumberChart extends ChartWidget
{
    use CalculatesChartData;

    public string $targetKey = 'quantity';
    public string $itemLabel = 'سفارش';

    protected ?string $heading = 'نمودار تعداد سفارش';

    protected function getType(): string
    {
        return 'line';
    }
}
