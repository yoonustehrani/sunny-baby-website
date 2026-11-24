<?php

namespace App\Filament\Pages\Analytics;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Filament\Resources\Orders\Widgets\OrdersNumberChart;
use App\Filament\Resources\Orders\Widgets\OrdersRevenueChart;
use App\Filament\Resources\Orders\Widgets\OrdersSalesOverview;
use App\Filament\Resources\Orders\Widgets\OrderStatusesPieChart;
use App\Filament\Resources\Orders\Widgets\OrderTypesPieChart;
use App\Filament\Resources\Orders\Widgets\OrderTypesRevenuePieChart;
use App\Filament\Traits\StatsPageDatesMethods;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Override;
use UnitEnum;

class OrdersStats extends Page
{
    use InteractsWithForms, StatsPageDatesMethods;

    protected string $view = 'filament.pages.analytics.orders-stats';

    protected static ?string $navigationLabel = 'آمار سفارش‌ها';

    protected static string|UnitEnum|null $navigationGroup = 'تجزیه و تحلیل';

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
            ],
            'userId' => null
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
                ->label('نوع سفارش')  
                ->options(OrderType::class)
                ->multiple()
                ->reactive(),
            Select::make('userId')
                ->reactive()
                ->label('خریدار')
                ->searchable()
                ->getSearchResultsUsing(function (?string $search): array {
                    $query = User::query();

                    if (filled($search)) {
                        $query->where('phone_number', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "{$search}%");
                    }

                    return $query->limit(5)->get()->mapWithKeys(function ($model, $key) {
                        return [$model->getKey() => "{$model->name}($model->phone_number)"];
                    })->toArray();
                })
                ->getOptionLabelUsing(
                    fn (string $value): ?string => User::find($value)?->id
                )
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
                'orderType' => $this->data['orderType'],
                'userId' => $this->data['userId']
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
