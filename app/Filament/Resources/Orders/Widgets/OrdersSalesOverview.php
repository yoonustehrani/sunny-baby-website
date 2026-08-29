<?php

namespace App\Filament\Resources\Orders\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrdersSalesOverview extends StatsOverviewWidget
{
    use HasBaseQuery;
    
    protected function getStats(): array
    {
        $sums = $this->getBaseQueryClone()
            ->paid()
            // ->whereBetween('created_at', [now()->setTime(0,0), now()->setTime(23,59)])
            ->selectRaw('COUNT(*) as count, SUM(total_paid) as sum_total_paid, SUM(shipping_total) as sum_shipping_total')
            ->first()
            ->toArray();
        
        $sums = array_map('intVal', $sums);

        return [
            Stat::make('تعداد سفارش', number_format($sums['count'])),
            Stat::make('دریافتی ناخالص', format_price($sums['sum_total_paid'])),
            Stat::make('هزینه ارسال', format_price($sums['sum_shipping_total'])),
            Stat::make('دریافتی خالص', format_price($sums['sum_total_paid'] - $sums['sum_shipping_total']))
        ];
    }
}
