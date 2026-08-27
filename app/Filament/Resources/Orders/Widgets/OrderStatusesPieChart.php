<?php

namespace App\Filament\Resources\Orders\Widgets;

use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class OrderStatusesPieChart extends ChartWidget
{
    use HasBaseQuery;
    
    protected ?string $heading = 'تعداد سفارش';
    protected ?string $description = 'بر حسب وضعیت سفارش';

    protected function getData(): array
    {
        $statuses = $this->getBaseQueryClone()->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')->get()
            ->map(function($item) {
                $color = $this->getItemColor($item->status->getColor());
                return [
                    'label' => $item->status->getLabel(),
                    'count' => $item->count,
                    'borderColor' => $color,
                    'backgroundColor' => get_transparent_oklch($color, 20),
                ];
            });
        return [
            'datasets' => [[
                'fill' => 'start',
                'label' => 'تعداد سفارش',
                'data' => $statuses->pluck('count')->toArray(),
                'borderColor' => $statuses->pluck('borderColor')->toArray(),
                'backgroundColor' => $statuses->pluck('backgroundColor')->toArray(),
            ]],
            'labels' => $statuses->pluck('label')->toArray()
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
