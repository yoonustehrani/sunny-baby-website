<?php

namespace App\Filament\Resources\Products\Widgets\General;

use App\Filament\Resources\Products\Widgets\Traits\HasGenralBaseQuery;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProductSalesOverview extends StatsOverviewWidget
{
    use HasGenralBaseQuery;

    protected function getStats(): array
    {
        $orderCounts = $this->getBaseQueryClone()->distinct('order_id')->count('order_id');

        $sums = $this->getBaseQueryClone()->selectRaw('SUM(unit_price * quantity) as total_price, SUM(unit_discount * quantity) as total_discount')->first()->toArray();

        $sums = array_map('intVal', $sums);
        // $sums = $this->getBaseQueryClone()
        //     ->paid()
        //     // ->whereBetween('created_at', [now()->setTime(0,0), now()->setTime(23,59)])
        //     ->selectRaw('COUNT(*) as count, SUM(total_paid) as sum_total_paid, SUM(shipping_total) as sum_shipping_total')
        //     ->first()
        //     ->toArray();
        
        // $sums = array_map('intVal', $sums);

        return [
            Stat::make('تعداد سفارش', $orderCounts),
            Stat::make('ارزش محصولات', format_price($sums['total_price'])),
            Stat::make('تخفیف محصولات', format_price($sums['total_discount'])),
            Stat::make('فروش', format_price($sums['total_price'] - $sums['total_discount']))
        ];
    }
}
