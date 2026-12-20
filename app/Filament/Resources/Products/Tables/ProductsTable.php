<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\ProductType;
use App\Filament\Exports\ProductExporter;
use App\Models\Product;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('row')
                    ->translateLabel()
                    ->rowIndex()
                    ->toggleable(),

                ImageColumn::make('image')
                    ->label('')
                    ->getStateUsing(fn (Product $record) =>
                        getProductCoverImage($record)?->thumbnail_url
                    )
                    ->toggleable(),

                TextColumn::make('title')
                    ->translateLabel()
                    ->wrap()
                    ->searchable(['products.title'])
                    ->toggleable(),

                TextColumn::make('type')
                    ->badge()
                    ->translateLabel()
                    ->toggleable(),

                TextColumn::make('sku')
                    ->label('SKU')
                    ->translateLabel()
                    ->searchable(['products.sku'])
                    ->toggleable(),

                TextColumn::make('price')
                    ->placeholder('-')
                    ->getStateUsing(function (Product $record) {
                        $price = $record->isVariable()
                            ? [$record->min_price, $record->max_price]
                            : $record->price;

                        return $price ? format_price($price) : null;
                    })
                    ->translateLabel()
                    ->sortable(true, function ($query, $direction) {
                        if ($direction === 'desc') {
                            $query->orderBy('max_price', 'desc');
                        } else {
                            $query->orderBy('min_price', 'asc');
                        }
                    })
                    ->toggleable(),

                TextColumn::make('stock')
                    ->label('موجودی')
                    ->numeric()
                    ->color(fn (int $state) =>
                        $state == 0 ? 'danger' : null
                    )
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('cats')
                    ->label('دسته‌بندی‌ها')
                    ->wrap()
                    ->html()
                    ->getStateUsing(fn ($record) => implode(
                        '<br>',
                        flattenCategoryTree(
                            buildCategoryTree($record->categories->toArray())
                        )
                    ))
                    ->toggleable()
                    ->translateLabel(),

                TextColumn::make('created_at')
                    ->translateLabel()
                    ->jalaliDateTime()
                    ->sortable()
                    ->wrap()
                    ->toggleable(),

                TextColumn::make('updated_at')
                    ->translateLabel()
                    ->jalaliDateTime()
                    ->sortable()
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->translateLabel()
                    ->options(ProductType::class),

                SelectFilter::make('categories')
                    ->query(function ($query, $data) {
                        if ($data['values']) {
                            $query->whereHas(
                                'categories',
                                fn ($q2) => $q2->whereIn('id', $data['values'])
                            );
                        }
                    })
                    ->options(fn () => get_categories_tree())
                    ->multiple()
                    ->searchable()
                    ->translateLabel(),

                TernaryFilter::make('is_active')
                    ->label('فعال بودن')
                    ->trueLabel('فعال')
                    ->falseLabel('غیرفعال'),

                TrashedFilter::make(),
            ], FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make('export-bulk-products')
                        ->label('خروجی محصولات انتخاب شده')
                        ->exporter(ProductExporter::class)
                        ->columnMappingColumns(3)
                        ->icon(Heroicon::DocumentArrowUp),

                    DeleteBulkAction::make(),

                    self::productsBulkPriceEdit(),

                    self::productsBulkStockEdit(),
                ]),
            ])
            ->headerActions([
                ExportAction::make()
                    ->color('primary')
                    ->label('خروجی محصولات')
                    ->icon(Heroicon::DocumentArrowUp)
                    ->exporter(ProductExporter::class)
                    ->columnMappingColumns(3),
            ]);
    }

    /**
     * Check whether the selection contains variable products.
     */
    protected static function hasVariableProducts(
        EloquentCollection $records
    ): bool {
        return $records->contains(
            fn (Product $product) =>
                $product->type === ProductType::VARIABLE
        );
    }

    /**
     * Notify the user when variable products are selected.
     */
    protected static function notifyVariableProducts(): void
    {
        Notification::make()
            ->danger()
            ->title('امکان ویرایش وجود ندارد')
            ->body('در لیست انتخابی نباید محصول متغیردار حضور داشته باشد.')
            ->send();
    }

    protected static function productsBulkStockEdit(): BulkAction
    {
        return BulkAction::make('productsBulkStockEdit')
            ->label('ویرایش موجودی گروهی')
            ->icon('heroicon-o-pencil-square')
            ->schema([
                Grid::make(3)
                    ->schema([
                        TextInput::make('stock')
                            ->translateLabel()
                            ->numeric(),

                        TextInput::make('low_stock_count')
                            ->label('حداقل موجودی')
                            ->numeric(),
                    ]),
            ])
            ->beforeFormFilled(function (
                EloquentCollection $records,
                BulkAction $action
            ) {
                if (self::hasVariableProducts($records)) {
                    self::notifyVariableProducts();

                    $action->halt();
                }
            })
            ->action(function (
                EloquentCollection $records,
                array $data
            ): void {
                // Additional protection before updating records.
                if (self::hasVariableProducts($records)) {
                    self::notifyVariableProducts();

                    return;
                }

                $data = array_filter(
                    $data,
                    fn ($value) => $value !== null && $value !== ''
                );

                if (empty($data)) {
                    return;
                }

                $data = array_map('intval', $data);

                DB::transaction(function () use ($records, $data) {
                    $records->each->update($data);
                }, 3);

                Notification::make()
                    ->success()
                    ->body('تغییر اطلاعات مربوطه با موفقیت انجام شد.')
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    protected static function productsBulkPriceEdit(): BulkAction
    {
        return BulkAction::make('productsBulkPriceEdit')
            ->label('ویرایش مشخصات گروهی')
            ->icon('heroicon-o-pencil-square')
            ->schema([
                Grid::make(3)
                    ->schema([
                        TextInput::make('price')
                            ->translateLabel()
                            ->numeric()
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->suffix('تومان'),

                        TextInput::make('discounted_price')
                            ->translateLabel()
                            ->numeric()
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->suffix('تومان'),

                        TextInput::make('affiliate_price')
                            ->translateLabel()
                            ->numeric()
                            ->mask(RawJs::make('$money($input)'))
                            ->stripCharacters(',')
                            ->suffix('تومان'),

                        TextInput::make('weight')
                            ->label('وزن')
                            ->numeric()
                            ->suffix('گرم'),
                    ]),
            ])
            ->beforeFormFilled(function (
                EloquentCollection $records,
                BulkAction $action
            ) {
                if (self::hasVariableProducts($records)) {
                    self::notifyVariableProducts();

                    $action->halt();
                }
            })
            ->action(function (
                EloquentCollection $records,
                array $data
            ): void {
                // Additional protection before updating records.
                if (self::hasVariableProducts($records)) {
                    self::notifyVariableProducts();

                    return;
                }

                $data = array_filter(
                    $data,
                    fn ($value) => $value !== null && $value !== ''
                );

                if (empty($data)) {
                    return;
                }

                $data = array_map('intval', $data);

                DB::transaction(function () use ($records, $data) {
                    $records->each->update($data);
                }, 3);

                Notification::make()
                    ->success()
                    ->body('تغییر قیمت با موفقیت انجام شد.')
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }
}
