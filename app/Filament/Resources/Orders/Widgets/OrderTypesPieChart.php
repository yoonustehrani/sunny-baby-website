<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Enums\OrderType;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class OrderTypesPieChart extends ChartWidget
{
    use HasBaseQuery;

    protected ?string $heading = 'تعداد سفارش';
    protected ?string $description = 'بر حسب نقش سفارش دهنده';

    protected function getData(): array
    {
        $types = $this->getBaseQueryClone()->selectRaw('type, COUNT(*) as count')
            ->groupBy('type')->get()
            ->map(function($item) {
                $color = $this->getItemColor($item->type->getColor());
                return [
                    'label' => $item->type->getLabel(),
                    'count' => $item->count,
                    'borderColor' => $color,
                    'backgroundColor' => get_transparent_oklch($color, 20),
                ];
            });
        return [
            'datasets' => [[
                'fill' => 'start',
                'label' => 'تعداد سفارش',
                'data' => $types->pluck('count')->toArray(),
                'borderColor' => $types->pluck('borderColor')->toArray(),
                'backgroundColor' => $types->pluck('backgroundColor')->toArray(),
            ]],
            'labels' => $types->pluck('label')->toArray()
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }

    protected function getItemColor(string $name)
    {
        $all = Filament::getCurrentPanel()->getColors();
        return $all[$name][500] ?? $all['primary'][500];
    }
}
