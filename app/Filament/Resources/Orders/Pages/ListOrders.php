<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Pages\Analytics\OrdersStats;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Widgets\OrderListStatsOverview;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Override;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('show-stats')
                ->color('gray')
                ->label('مشاهده آمار')
                ->icon(Heroicon::OutlinedChartPie)
                ->url(fn() => OrdersStats::getUrl()),
        ];
    }
    
    #[Override]
    protected function getHeaderWidgets(): array
    {
        return [
            OrderListStatsOverview::class
        ];
    }
}
