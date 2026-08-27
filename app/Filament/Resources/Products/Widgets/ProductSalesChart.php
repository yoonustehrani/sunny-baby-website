<?php

namespace App\Filament\Resources\Products\Widgets;

use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Support\Colors\Color;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Morilog\Jalali\Jalalian;
use Override;

class ProductSalesChart extends ChartWidget
{
    use CalculatesSalesData;

    protected string $targetKey = 'quantity';
    protected string $datasetLabel = 'تعداد محصولات';

    protected ?string $heading = 'تعداد محصولات فروش رفته';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    #[Override]
    protected function getOptions(): array|RawJs|null
    {
        return [
            'scales' => [
                'y' => [
                    'beginAtZero' => true
                ]
            ]
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
