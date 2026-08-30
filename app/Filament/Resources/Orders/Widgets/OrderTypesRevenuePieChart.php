<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Enums\OrderType;
use Filament\Facades\Filament;
use Filament\Widgets\ChartWidget;

class OrderTypesRevenuePieChart extends ChartWidget
{
    use HasBaseQuery;

    protected ?string $heading = 'مجموع فروش' . ' (تومان)';
    protected ?string $description = 'بر حسب نقش سفارش دهنده';

    protected function getData(): array
    {
        $types = $this->getBaseQueryClone()
            ->selectRaw('type, SUM(total_paid) as total')
            ->groupBy('type')->get()
            ->map(function($item) {
                $color = $this->getItemColor($item->type->getColor());
                return [
                    'label' => $item->type->getLabel(),
                    'total' => $item->total,
                    'borderColor' => $color,
                    'backgroundColor' => get_transparent_oklch($color, 20),
                ];
            });
        return [
            'datasets' => [[
                'fill' => 'start',
                'label' => 'تعداد سفارش',
                'data' => $types->pluck('total')->toArray(),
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
