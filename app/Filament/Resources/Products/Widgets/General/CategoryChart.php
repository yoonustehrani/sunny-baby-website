<?php

namespace App\Filament\Resources\Products\Widgets\General;

use App\Filament\Resources\Products\Widgets\Traits\HasGenralBaseQuery;
use App\Models\Category;
use Filament\Support\Colors\Color;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;

abstract class CategoryChart extends ChartWidget
{
    use HasGenralBaseQuery;

    public static string $defaultDatasetLabel = '';

    abstract protected static function calculateData(Collection $array);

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

        $datasets = [];

        if (! $this->categories) {
            $datasets = [$this->getSingleDataset($items, $labels, $monthly)];
        } else {
            $categories = Category::whereIn('id', $this->categories)->get();
            $colors = [Color::Amber, Color::Blue, Color::Red, Color::Green];
            foreach ($categories as $category) {
                $products = $category->products()->pluck('id');
                $dataset = $this->getSingleDataset(                    
                    $items->filter(fn($item) => $products->contains($item->product_id)),
                    $labels,
                    $monthly,
                    $category->name
                );
                $color = $colors[count($datasets)][500];
                $dataset['borderColor'] = $color;
                $dataset['backgroundColor'] = $color;
                array_push($datasets, $dataset);
            }
        }

        return compact('datasets', 'labels');
    }

    protected function getSingleDataset(Collection $items, array $labels, bool $monthly, ?string $datasetLabel = null)
    {
        if (! $datasetLabel) {
            $datasetLabel = static::$defaultDatasetLabel;
        }
        $items = $items->map(fn($item) => [
            'quantity' => $item->quantity,
            'total' => $item->total,
            'order_id' => $item->order_id,
            'product_id' => $item->product_id,
            'label' => $monthly ? jalali($item->updated_at)->format('Y/F') : jalali($item->updated_at)->format('Y/m/d'),
            'date' => $item->updated_at
        ]);

        $data = collect($labels)->mapWithKeys(fn($x) => [$x => 0]);

        $grouped = $items->groupBy('label');
        
        
        $grouped->each(function($array, $key) use ($data) {
            $data->put($key, static::calculateData($array));
        });

        $dataset = [
            'label' => $datasetLabel,
            'data' => $data,
        ];
    
        return $dataset;
    }
}