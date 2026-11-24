<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductType;
use App\Filament\Pages\Analytics\ProductStats;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Widgets\ProductsOverview;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Override;

class ListProducts extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('show-stats')
                ->color('gray')
                ->label('مشاهده آمار')
                ->icon(Heroicon::OutlinedChartPie)
                ->url(fn() => ProductStats::getUrl()),
        ];
    }

    #[Override]
    protected function getHeaderWidgets(): array
    {
        return [
            ProductsOverview::class
        ];
    }

    #[Override]
    public function getMaxContentWidth(): Width|string|null
    {
        return 'full';
    }
    // public function getMaxContentWidth(): MaxWidth|string|null
    // {
    //     return MaxWidth::Full;
    // }
    public function table(Table $table): Table
    {
        return parent::table($table)->modifyQueryUsing(function($query) {
            $query->notVariants()->with('cover_images.file', 'cover_image.file', 'categories')->selectRaw('
                products.*,
                CASE
                    WHEN products.price IS NULL THEN MIN(p2.price)
                    WHEN MIN(p2.price) IS NULL THEN products.price
                    ELSE LEAST(products.price, MIN(p2.price))
                END AS min_price,

                CASE
                    WHEN products.price IS NULL THEN MAX(p2.price)
                    WHEN MAX(p2.price) IS NULL THEN products.price
                    ELSE GREATEST(products.price, MAX(p2.price))
                END AS max_price
            ')->leftJoin(
                'products as p2',
                function ($join) {
                    $join->on('p2.parent_id', '=', 'products.id');
                }
            )->groupBy('products.id');
        });
    }
}
