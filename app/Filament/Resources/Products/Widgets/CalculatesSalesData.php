<?php

namespace App\Filament\Resources\Products\Widgets;

use App\Filament\Resources\Products\Widgets\HasBaseQuery;

trait CalculatesSalesData
{
    use HasBaseQuery;

    protected function getData(): array
    {
        $items = $this->getBaseQueryClone()
            ->get();

        $endDate = $this->endDate ?: now()->format('Y-m-d');

        $diffInMonths = intval(jalali($this->startDate)->toCarbon()->diffInMonths(
            jalali($endDate)->toCarbon()
        ));
        
        $diffInDays = intval(jalali($this->startDate)->toCarbon()->diffInDays(
            jalali($endDate)->toCarbon()
        ));

        $monthly = $diffInMonths > 2;

        $labels = [];
        $jalaliStart = jalali($this->startDate);

        if ($monthly) {
            for ($i = 0; $i < ($diffInMonths + 1); $i++) { 
                $new = $i == 0 ? $jalaliStart : $jalaliStart->addMonths($i);
                $labels[] = $new->format('Y/F');
                unset($new);
            }
        } else {
            for ($i = 0; $i < ($diffInDays + 1); $i++) { 
                $new = $i == 0 ? $jalaliStart : $jalaliStart->addDays($i);
                $labels[] = $new->format('Y/m/d');
                unset($new);
            }
        }

        $datasets = $this->getProducts()->values()->map(function ($product, $key) use($items, $monthly, $labels) {
                $items = $items->filter(fn($x) => $x->product_id === $product->getKey())->map(fn($item) => [
                    'quantity' => $item->quantity,
                    'total' => $item->total,
                    'label' => $monthly ? jalali($item->updated_at)->format('Y/F') : jalali($item->updated_at)->format('Y/m/d'),
                    'date' => $item->updated_at
                ]);

                $data = collect($labels)->mapWithKeys(fn($x) => [$x => 0]);

                $grouped = $items->groupBy('label');
                
                
                $grouped->each(function($array, $key) use ($data) {
                    $data->put($key, $array->sum($this->targetKey));
                });

                $colors = get_filament_colors()->toArray();
                return [
                    'label' => $product->title,
                    'data' => $data,
                    'borderColor' => [$colors[$key]],
                    'backgroundColor' => [get_transparent_oklch($colors[$key], 20)],
                ];
            })->toArray();

        return [
            'labels' => $labels,
            'datasets' => $datasets
        ];
    }
}