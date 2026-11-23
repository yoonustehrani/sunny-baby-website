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
                ->options(function() {
                    $categories = Category::all();
                    return flattenCategoryTree(buildCategoryTree($categories));
                })
                ->multiple()
                ->searchable()
                ->translateLabel()
                ->maxItems(4)
                ->live()
                ->reactive(),
            Select::make('productIds')
                ->multiple()
                ->label('محصولات')
                ->required()
                ->translateLabel()
                ->searchable()
                ->getSearchResultsUsing(function (?string $search): array {
                    $query = Product::query()
                        // ->forShopList()
                        ->with('cover_images.file');

                    if (filled($search)) {
                        $query->where('title', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "{$search}%");
                    }

                    return $query
                        ->limit(5)
                        ->get()
                        ->mapWithKeys(function (Product $product): array {
                            return [
                                $product->id => product_select_option_html($product),
                            ];
                        })
                        ->all();
                })
                ->allowHtml()
                ->getOptionLabelsUsing(
                    fn (string $value): ?string => Product::find($value)?->id
                ),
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
