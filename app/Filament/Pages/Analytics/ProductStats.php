<?php

namespace App\Filament\Pages\Analytics;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Widgets\ProductOrderTypePieChart;
use App\Filament\Resources\Products\Widgets\ProductSalesChart;
use App\Filament\Resources\Products\Widgets\ProductSalesTotalChart;
use App\Filament\Resources\Products\Widgets\ProductStatsOverview;
use App\Filament\Traits\StatsPageDatesMethods;
use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Override;

class ProductStats extends Page
{
    use StatsPageDatesMethods;

    public ?Product $record = null;

    protected static string $resource = ProductResource::class;

    protected string $view = 'filament.pages.analytics.product-stats';

    protected static bool $shouldRegisterNavigation = false;

    #[Override]
    public function getTitle(): string|Htmlable
    {
        return 'آمار محصول: ' . $this->record?->title;
    }

    public function mount(): void
    {
        $productId = request()->query('productId');
        $this->record = $productId ? Product::findOrFail($productId) : null;
        // parent::mount($record);

        // abort_if($this->record?->type === ProductType::VARIANT, 403);

        // Single array, with dates formatted as strings
        $this->form->fill([
            'startDate' => $this->getFirstDayOfMonth(),
            'endDate' => $this->getToday(),
            'productId' => $this->record?->getKey()
        ]);
    }

    #[Override]
    public function getWidgetData(): array
    {
        if ($this->form->validate()) {
            return [
                'record' => $this->record,
                'startDate' => $this->data['startDate'] ?? null,
                'endDate' => $this->data['endDate'] ?? null,
            ];
        }
        return [];
    }

    public function form(Schema $schema): Schema
    {
        return $this->getDateForm($schema, [
            Select::make('productId')
                ->label('محصول')
                ->searchable()
                ->getSearchResultsUsing(function (?string $search): array {
                    $query = Product::query()
                        ->forShopList()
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
                ->getOptionLabelUsing(
                    fn (string $value): ?string => $value ? product_select_option_html(Product::find($value)) : null
                )
                ->live()
                ->afterStateUpdated(function($state) {
                    $this->redirect(self::getUrl(['productId' => $state]), navigate: true);
                })
        ]);
    }

    #[Override]
    protected function getFooterWidgets(): array
    {
        return $this->record ? [
            ProductStatsOverview::class,
            ProductOrderTypePieChart::class,
            ProductSalesTotalChart::class,
            ProductSalesChart::class
        ] : [];
    }
}