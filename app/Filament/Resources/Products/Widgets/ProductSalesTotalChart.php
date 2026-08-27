<?php

namespace App\Filament\Resources\Products\Widgets;

use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;
use Override;

class ProductSalesTotalChart extends ChartWidget
{
    use CalculatesSalesData;

    protected string $targetKey = 'total';
    protected string $datasetLabel = 'مجموع فروش محصولات';

    protected ?string $heading = 'مجموع مبلغ فروش محصولات';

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
