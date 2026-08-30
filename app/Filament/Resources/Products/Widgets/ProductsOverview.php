<?php

namespace App\Filament\Resources\Products\Widgets;

use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Product;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProductsOverview extends StatsOverviewWidget
{
    use InteractsWithPageTable;

    protected function getStats(): array
    {
        $total_count = Product::query()->notVariants()->count();
        $active_count = Product::query()->forShopList()->where('is_active', true)->count();
        $diff = $total_count - $active_count;

        return [
            Stat::make('مجموع محصولات', $total_count),
            Stat::make('محصولات فعال', $active_count)
                ->description(trans_choice("inactive_products_count", $diff, ['n' => $diff]))
                ->color($diff > 0 ? 'danger' : 'success')
        ];
    }

    protected function getTablePage(): string
    {
        return ListProducts::class;
    }
}
