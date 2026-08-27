<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class OrderListStatsOverview extends StatsOverviewWidget
{
    protected int|array|null $columns = 4;
    protected function getStats(): array
    {
        $data = DB::table('orders')
            ->whereNull('deleted_at')
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->pluck('count', 'status')
            ->toArray();

        return array_map(
            fn($status) => Stat::make($status->getLabel(), number_format($data[$status->value] ?? 0)),
            OrderStatus::cases()
        );
    }
}
