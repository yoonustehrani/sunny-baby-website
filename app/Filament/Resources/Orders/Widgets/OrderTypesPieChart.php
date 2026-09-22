<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Enums\OrderType;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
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
        $colors = [Color::Amber, Color::Lime, Color::Purple, Color::Red, Color::Pink, Color::Blue, Color::Green];
        $colors = array_map(fn($c) => $c[500], $colors);

        return [
            'datasets' => [[
                'fill' => 'start',
                'label' => 'تعداد سفارش',
                'data' => $types->pluck('count')->toArray(),
                'borderColor' => $colors,
                'backgroundColor' => array_map(fn($c) => get_transparent_oklch($c, 30), $colors),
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
