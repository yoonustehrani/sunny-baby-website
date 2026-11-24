<?php

namespace App\Filament\Pages\Analytics;

use App\Filament\Resources\Products\Widgets\General\{
    NumberOfOrdersChart,
    OrdersRevenuePieChart,
    ProductSalesOverview,
    ProductSalesTable,
    RevenueOfOrdersChart
};
use App\Filament\Traits\StatsPageDatesMethods;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;
use Override;

class ProductsStats extends Page
{
    use StatsPageDatesMethods;

    protected string $view = 'filament.pages.analytics.products-stats';

    protected static ?string $navigationLabel = 'آمار محصولات';

    protected static string|UnitEnum|null $navigationGroup = 'تجزیه و تحلیل';

    protected static ?string $title = 'آمار محصولات';

    public function mount(): void
    {
        $this->form->fill([
            'startDate' => $this->getFirstDayOfMonth(),
            'endDate' => $this->getToday(),
            'categories' => null,
        ]);
    }

    #[Override]
    protected function getHeaderActions(): array
    {
        return [
            Action::make('single-stats')
                ->icon(Heroicon::OutlinedChartPie)
                ->label('آمار تکی')
                ->button()
                ->color('gray')
                ->url(fn() => ProductStats::getUrl())
        ];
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
                ->options(fn() => get_categories_tree())
                ->multiple()
                ->searchable()
                ->translateLabel()
                ->maxItems(4)
                ->live()
                ->reactive(),
            // Select::make('productIds')
            //     ->multiple()
            //     ->label('محصولات')
            //     ->required()
            //     ->translateLabel()
            //     ->searchable()
            //     ->getSearchResultsUsing(function (?string $search): array {
            //         $query = Product::query()
            //             // ->forShopList()
            //             ->with('cover_images.file');

            //         if (filled($search)) {
            //             $query->where('title', 'like', "%{$search}%")
            //                 ->orWhere('sku', 'like', "{$search}%");
            //         }

            //         return $query
            //             ->limit(5)
            //             ->get()
            //             ->mapWithKeys(function (Product $product): array {
            //                 return [
            //                     $product->id => product_select_option_html($product),
            //                 ];
            //             })
            //             ->all();
            //     })
            //     ->allowHtml()
            //     ->getOptionLabelsUsing(
            //         fn (string $value): ?string => Product::find($value)?->id
            //     ),
                // ->afterStateUpdated(function (callable $set, callable $get) {
                //     $set('variation', false);
                //     $set('quantity', false);
                //     $p = $get('product');
                //     if (is_null($p)) {
                //         $set('parent_product_id', null);
                //         $set('product_id', null);
                //         return;
                //     }

                //     $p = Product::find($p);
                //     if ($p->type == ProductType::VARIABLE) {
                //         $set('product_id', null);
                //         $set('parent_product_id', $p->id);
                //     } else {
                //         $set('product_id', $p->id);
                //         $set('parent_product_id', null);
                //     }
                // }),
            // Select::make('productIds')
            //     ->multiple()
            //     ->searchable()
            //     ->translateLabel()
            //     ->maxItems(4)
            //     ->live()
            //     ->reactive()
            //     ->getSearchResultsUsing(function(string $search) {
            //         $query = Product::query()
            //             ->where('id', '<>', $this->getOwnerRecord()->getKey())
            //             ->notVariants();
            //         if ($search) {
            //             $query->where('title', 'like', "%{$search}%")
            //                 ->orWhere('sku', 'like', "%{$search}%");
            //         }
            //         return $query->limit(5)->pluck('title', 'id');
            //     })
            //     ->getOptionLabelsUsing(function (array $values) {
            //         return Product::query()
            //             ->whereIn('id', $values)
            //             // ->pluck($columns[0], 'id')
            //             ->toArray();
            //     })
        ]);
    }
}

