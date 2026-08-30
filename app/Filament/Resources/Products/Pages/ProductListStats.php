<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Widgets\General\NumberOfOrdersChart;
use App\Filament\Resources\Products\Widgets\General\OrdersRevenuePieChart;
use App\Filament\Resources\Products\Widgets\General\ProductSalesOverview;
use App\Filament\Resources\Products\Widgets\General\ProductSalesTable;
use App\Filament\Resources\Products\Widgets\General\RevenueOfOrdersChart;
use App\Filament\Traits\StatsPageDatesMethods;
use App\Models\Category;
use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Override;

class ProductListStats extends Page
{
    use StatsPageDatesMethods;

    protected static string $resource = ProductResource::class;

    protected string $view = 'filament.resources.products.pages.product-list-stats';

    protected static ?string $title = 'آمار فروش محصولات';

    public function mount(): void
    {
        $this->form->fill([
            'startDate' => $this->getFirstDayOfMonth(),
            'endDate' => $this->getToday(),
            'categories' => null,
        ]);
    }

    #[Override]
    protected function getFooterWidgets(): array
    {
        return [
            ProductSalesOverview::class,
            ProductSalesTable::class,
            NumberOfOrdersChart::class,
            RevenueOfOrdersChart::class,
            OrdersRevenuePieChart::class,
        ];
    }

    #[Override]
    public function getWidgetData(): array
    {
        if ($this->form->validate()) {
            return [
                'startDate' => $this->data['startDate'] ?? null,
                'endDate' => $this->data['endDate'] ?? null,
                'categories' => $this->data['categories'] ?? null
            ];
        }
        return [];
    }

    public function form(Schema $schema): Schema
    {
        return $this->getDateForm($schema, [
            Select::make('categories')
                ->label('دسته بندی ها')
                ->multiple()
                ->getSearchResultsUsing(function(?string $search) {
                    $query = Category::query()->limit(5);
                    if ($search) {
                        $query->where('name', 'like', "%{$search}%");
                    }
                    return $query->pluck('name', 'id');
                })->getOptionLabelsUsing(function(array $values) {
                    return Category::whereIn('id', $values)->pluck('name', 'id');
                })
                ->maxItems(4)
                ->live()
                ->reactive()
        ]);
    }
}
