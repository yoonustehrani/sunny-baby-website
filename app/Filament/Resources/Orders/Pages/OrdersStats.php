<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Widgets\OrdersNumberChart;
use App\Filament\Resources\Orders\Widgets\OrdersRevenueChart;
use App\Filament\Resources\Orders\Widgets\OrdersSalesOverview;
use App\Filament\Resources\Orders\Widgets\OrderStatusesPieChart;
use App\Filament\Resources\Orders\Widgets\OrderTypesPieChart;
use App\Filament\Resources\Orders\Widgets\OrderTypesRevenuePieChart;
use App\Filament\Traits\StatsPageDatesMethods;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Override;

class OrdersStats extends Page
{
    use InteractsWithForms, StatsPageDatesMethods;

    protected string $view = 'filament.resources.orders.pages.orders-stats';

    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'آمار سفارش ها';

    public function mount()
    {
        $this->form->fill([
            'startDate' => $this->getFirstDayOfMonth(),
            'endDate' => $this->getToday(),
            'orderType' => [
                OrderType::ADMIN_ORDER,
                OrderType::AFFILIATE_ORDER,
                OrderType::CUSTOMER_ORDER
            ],
            'orderStatus' => [
                OrderStatus::PROCESSING->value,
                OrderStatus::PACKAGED->value,
                OrderStatus::SHIPPED->value,
            ]
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $this->getDateForm($schema, [
            Select::make('orderStatus')
                ->label('وضعیت سفارش')
                ->options(OrderStatus::class)
                ->multiple()
                ->reactive(),
            Select::make('orderType')
                ->label('سفارش دهنده')  
                ->options(OrderType::class)
                ->multiple()
                ->reactive(),
        ]);
    }

    #[Override]
    public function getWidgetData(): array
    {
        if ($this->form->validate()) {
            return [
                'record' => null,
                'startDate' => $this->data['startDate'] ?? null,
                'endDate' => $this->data['endDate'] ?? null,
                'orderStatus' => $this->data['orderStatus'],
                'orderType' => $this->data['orderType']
            ];
        }
        return [];
    }

    #[Override]
    protected function getHeaderWidgets(): array
    {
        return [
            OrdersSalesOverview::class,
            OrderTypesPieChart::class,
            OrderStatusesPieChart::class,
            OrderTypesRevenuePieChart::class,
            OrdersNumberChart::class,
            OrdersRevenueChart::class,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            
        ];
    }
}
