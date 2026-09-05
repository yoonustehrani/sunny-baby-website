<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Support\RawJs;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Ramsey\Collection\Collection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            // ->searchable(['products.type', 'products.sku'])
            ->columns([
                TextColumn::make('row')
                    ->translateLabel()
                    ->rowIndex()
                    ->toggleable(),
                ImageColumn::make('image')
                    ->label('')
                    ->getStateUsing(function(Product $record) {
                        $image = $record->cover_images->count() > 0 ? $record->cover_images->first() : $record->cover_image;
                        if(!$image && $record->parent_id) {
                            $image = $record->parent->cover_images->first();
                        }
                        return $image?->file->thumbnail_url;
                    })->toggleable(),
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
                    ->getStateUsing(function(Product $record) {
                        $price = $record->isVariable() ? [$record->min_price, $record->max_price] : $record->price;
                        return $price ? format_price($price) : null;
                    })
                    ->translateLabel()
                    ->sortable(true, function($query, $direction) {
                        if ($direction === 'desc') {
                            $query->orderBy('max_price', 'desc');
                        } else {
                            $query->orderBy('min_price', 'asc');
                        }
                    })
                    ->toggleable(),
                    // ->numeric()
                    // ->suffix(' تومان'),
                TextColumn::make('stock')
                    ->label('موجودی')
                    ->numeric()
                    ->color(function(int $state) {
                        if ($state == 0) {
                            return 'danger';
                        } else {
                            return null;
                        }
                    })
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('cats')
                    ->label('دسته‌بندی‌ها')
                    ->wrap()
                    ->html()
                    ->getStateUsing(function($record) {
                        return implode(
                            '<br>',
                            flattenCategoryTree(
                                buildCategoryTree($record->categories->toArray())
                            )
                        );
                    })
                    ->toggleable()
                    // ->getStateUsing(function(Product $record) {

                    // })
                    // ->formatStateUsing(fn($state) => $state->pluck('name')->implode('،'))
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
                    ->query(function($query, $data) {
                        if ($data['values']) {
                            $query->whereHas('categories', fn($q2) => $q2->whereIn('id', $data['values']));
                        }
                    })
                    ->options(function() {
                        $categories = Category::all();
                        return flattenCategoryTree(buildCategoryTree($categories));
                    })
                    ->multiple()
                    ->searchable()
                    ->translateLabel(),
                TernaryFilter::make('is_active')
                    ->label('فعال بودن')
                    ->trueLabel('فعال')
                    ->falseLabel('غیرفعال'),
                TrashedFilter::make()
            ], FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make()
            ])
        ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    self::productsBulkPriceEdit(),
                    self::productsBulkStockEdit(),
                ]),
            ]);
    }

    protected static function productsBulkStockEdit()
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
                    ])
            ])
            ->disabled(function (EloquentCollection $records): bool {
                $condition = $records->contains(
                    fn (Product $product) => $product->type === ProductType::VARIABLE
                );
                if ($condition) {
                    Notification::make()
                        ->body('در لیست انتخابی نباید محصول متغیردار حضور داشته باشد.')
                        ->danger()
                        ->send();
                }
                return $condition;
            })
            // ->before(function(EloquentCollection $records, BulkAction $action) {
            //     dd($records->filter(fn(Product $p) => $p->type === ProductType::VARIABLE)->count());
            //     if ($records->filter(fn(Product $p) => $p->type === ProductType::VARIABLE)->count() > 0) {
                    
            //         $action->halt();
            //     }
            // })
            ->action(function (EloquentCollection $records, array $data): void {
                $data = array_filter($data, fn($x) => $x);
                $data = array_map('intVal', $data);
                DB::transaction(function() use($records, $data) {
                    $records->each->update($data);
                }, 3);
                Notification::make()
                    ->success()
                    ->body('تغییر اطلاعات مربوطه با موفقیت انجام شد.')
                    ->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    protected static function productsBulkPriceEdit()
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
                    ])
            ])
            ->disabled(function (EloquentCollection $records): bool {
                $condition = $records->contains(
                    fn (Product $product) => $product->type === ProductType::VARIABLE
                );
                if ($condition) {
                    Notification::make()
                        ->body('در لیست انتخابی نباید محصول متغیردار حضور داشته باشد.')
                        ->danger()
                        ->send();
                }
                return $condition;
            })
            // ->before(function(EloquentCollection $records, BulkAction $action) {
            //     dd($records->filter(fn(Product $p) => $p->type === ProductType::VARIABLE)->count());
            //     if ($records->filter(fn(Product $p) => $p->type === ProductType::VARIABLE)->count() > 0) {
                    
            //         $action->halt();
            //     }
            // })
            ->action(function (EloquentCollection $records, array $data): void {
                $data = array_filter($data, fn($x) => $x);
                $data = array_map('intVal', $data);
                DB::transaction(function() use($records, $data) {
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
