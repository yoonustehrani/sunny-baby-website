<?php

namespace App\Filament\Resources\Orders\Widgets;

use Filament\Widgets\ChartWidget;

class OrdersNumberChart extends ChartWidget
{
    use CalculatesChartData;

    public string $targetKey = 'quantity';
    public string $itemLabel = 'سفارش';

    protected ?string $heading = 'نمودار تعداد سفارش';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '200px';

    protected function getType(): string
    {
        return 'line';
    }
}
