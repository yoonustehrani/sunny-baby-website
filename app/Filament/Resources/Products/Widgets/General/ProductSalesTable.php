<?php

namespace App\Filament\Resources\Products\Widgets\General;

use App\Filament\Pages\Analytics\ProductStats;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Widgets\Traits\HasGenralBaseQuery;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class ProductSalesTable extends TableWidget
{
    use HasGenralBaseQuery;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'محصولات فروخته شده';

    public function table(Table $table): Table
    {
        return ProductResource::table($table)
            ->description('آمار فروش این بخش فقط مربوط به آیتم های سفارش بوده و کدهای تخفیف استفاده شده روی سفارش ها در این بخش محاسبه نمی شود.')
            ->columns([
                TextColumn::make('row')
                    ->translateLabel()
                    ->rowIndex()
                    ->toggleable(),
                ImageColumn::make('image')
                    ->label('')
                    ->getStateUsing(function(Product $record) {
                        return getProductCoverImage($record)?->thumbnail_url;
                    })->toggleable(),
                TextColumn::make('title')
                    ->wrap()
                    ->searchable()
                    ->translateLabel()
                    ->url(fn(Product $record) => ProductStats::getUrl(['productId' => $record->getKey()]))
                    ->color('info'),
                TextColumn::make('type')
                    ->translateLabel()
                    ->badge(),
                TextColumn::make('total_quantity')
                    ->label('تعداد فروش')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('total_price')
                    ->label('ارزش مالی')
                    ->numeric()
                    ->suffix(' تومان')
                    ->sortable(),
                TextColumn::make('total_discount_sum')
                    ->label('مجموع تخفیف')
                    ->numeric()
                    ->suffix(' تومان')
                    ->sortable(),
                TextColumn::make('total_revenue')
                    ->label('فروش')
                    ->numeric()
                    ->suffix(' تومان')
                    ->sortable(),
            ])
            ->defaultSort('total_revenue', 'desc')
            ->query(function() {
                return Product::query()->with('cover_image.file', 'cover_images.file')->joinSub(
                    $this->getBaseQueryClone()
                        ->groupBy('product_id')
                        ->selectRaw('product_id, SUM(quantity) as total_quantity,
                            SUM(unit_price * quantity) as total_price,
                            SUM(unit_discount * quantity) as total_discount_sum,
                            SUM((unit_price - unit_discount) * quantity) as total_revenue'),
                    'p',
                    function ($join) {
                        $join->on(
                            'products.id',
                            '=',
                            'p.product_id'
                        );
                    }
                )
                ->groupBy('products.id');
            })
            // ->filters([])
            ->groupedBulkActions([

            ])
            ->recordActions([
                Action::make('view-stats')
                    ->url(fn(Product $record) => ProductStats::getUrl(['productId' => $record->getKey()]))
            ]);
    }
}
