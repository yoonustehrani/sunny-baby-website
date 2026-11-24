<?php

namespace App\Filament\Resources\Products\Widgets\General;

use App\Filament\Resources\Products\Widgets\Traits\HasGenralBaseQuery;
use App\Models\Category;
use Filament\Support\Colors\Color;
use Filament\Widgets\ChartWidget;
use Override;

class OrdersRevenuePieChart extends ChartWidget
{
    use HasGenralBaseQuery;

    protected ?string $heading = 'مجموع فروش بر حسب دسته‌بندی';

    protected function getData(): array
    {
        $items = $this->getBaseQueryClone()
            ->get();

        $selectedCategories = $this->categories ?: Category::whereNull('parent_id')->pluck('id')->toArray();
        
        $categories = Category::whereIn('id', $selectedCategories)->get();
        $colors = [Color::Amber, Color::Blue, Color::Red, Color::Green, Color::Pink];
        $colors = array_map(fn($c) => $c[500], $colors);

        $labels = $categories->pluck('name');
        
        $datasets = [];

        if ($selectedCategories) {
            $datasets = [[
                'data' => $categories->map(function(Category $category) use($items) {
                    $products = $category->products()->pluck('id');
                    return $items->filter(fn($item) => $products->contains($item->product_id))->map(fn($item) => $item->total)->sum();
                }),
                'label' => 'فروش',
                'fill' => 'start',
                'borderColor' => $colors,
                'backgroundColor' => array_map(fn($c) => get_transparent_oklch($c, 20), $colors)
            ]];
        }

        return compact('datasets', 'labels');
    }

    protected function getType(): string
    {
        return 'pie';
    }
}
