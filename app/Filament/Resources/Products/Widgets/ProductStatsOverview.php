<?php

namespace App\Filament\Resources\Products\Widgets;

use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class ProductStatsOverview extends StatsOverviewWidget
{
    use HasBaseQuery;

    protected function getStats(): array
    {
        if (! $this->record) {
            return [];
        }

        // 1. Total units sold
        $unitsSold = $this->getBaseQueryClone()->sum('quantity');

        // 2. Count of unique orders
        $uniqueOrders = $this->getBaseQueryClone()->distinct('order_id')->count('order_id');

        // Revenue = (unit_price - unit_discount) * quantity
        $netRevenue = $this->getBaseQueryClone()
            ->selectRaw('SUM((unit_price - unit_discount) * quantity) as net_total')
            ->value('net_total') ?? 0;

        // Total Product Discount applied
        $totalDiscount = $this->getBaseQueryClone()
            ->selectRaw('SUM(unit_discount * quantity) as discount_total')
            ->value('discount_total') ?? 0;

        return [
            Stat::make('فروش خالص', format_price($netRevenue))
                ->description('پس از اعمال تخفیف آیتم')
                ->color('primary'),

            Stat::make('فروش تعداد', number_format($unitsSold))
                ->description('مجموع خریداری شده')
                ->color('primary'),

            Stat::make('تعداد سفارش', number_format($uniqueOrders))
                ->description('مجموع سفارش های غیرتکراری')
                ->color('primary'),

            Stat::make('مجموع تخفیف', format_price($totalDiscount))
                ->description('مجموع تخفیف روی هر آیتم')
                ->color('primary'),
        ];
    }

    protected int|string|array $columnSpan = 1;
    protected int|array|null $columns = 2;
}
