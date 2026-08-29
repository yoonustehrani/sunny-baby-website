<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardTodaySalesStats extends StatsOverviewWidget
{
    use HasWidgetShield;

    protected ?string $heading = 'آمار فروش امروز';
    protected static ?int $sort = -2;

    protected static function getWidgetPermission(): ?string
    {
        return 'ViewAny:Order';
    }

    protected function getStats(): array
    {
        $sums = Order::query()
            ->paid()
            ->whereBetween('created_at', [now()->setTime(0,0), now()->setTime(23,59)])
            ->selectRaw('COUNT(*) as count, SUM(total_paid) as sum_total_paid, SUM(shipping_total) as sum_shipping_total')
            ->first()
            ->toArray();
        
        $sums = array_map('intVal', $sums);

        return [
            Stat::make('سفارشات', number_format($sums['count'])),
            Stat::make('دریافتی ناخالص امروز', format_price($sums['sum_total_paid'])),
            Stat::make('هزینه ارسال', format_price($sums['sum_shipping_total'])),
            Stat::make('دریافتی خالص', format_price($sums['sum_total_paid'] - $sums['sum_shipping_total']))
        ];
    }
}
