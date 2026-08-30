<?php

namespace App\Filament\Resources\Products\Widgets;

use App\Enums\OrderType;
use App\Models\Product;
use Filament\Facades\Filament;
use Filament\Support\Colors\Color;
use Filament\Widgets\ChartWidget;

class ProductOrderTypePieChart extends ChartWidget
{
    use HasBaseQuery;

    protected ?string $heading = 'محصول فروخته شده بر مبنای نوع سفارش';

    protected function getData(): array
    {
        if (! $this->record) {
            return [];
        }

        $orderTypes = $this->getBaseQueryClone()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->selectRaw('orders.type as type, COUNT(quantity) as quantity_count')
            ->groupBy('type')
            // ->distinct('type')  
            ->get();

        $colors = $orderTypes->map(function($x) {
            if (! $x->type) {
                return $this->getItemColor('gray');
            }
            return $this->getItemColor(OrderType::tryFrom($x->type)->getColor());
        });

        return [
            'datasets' => [[
                'label' => 'تعداد محصول',
                'data' => $orderTypes->map(fn($x) => $x->quantity_count),
                'fill' => 'start',
                'borderColor' => $colors->toArray(),
                'backgroundColor' => $colors->map(fn($x) => get_transparent_oklch($x, 20))->toArray(),
            ]],
            'labels' => $orderTypes->map(fn($x) => !$x->type ? '' : 'توسط ' . OrderType::tryFrom($x->type)->getLabel())->toArray(),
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
