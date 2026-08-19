<?php

namespace App\Filament\Resources\Products\Tables;

use App\Enums\ProductType;
use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                // TextColumn::make('parent_id')
                //     ->numeric()
                //     ->sortable(),
                // TextColumn::make('brand_id')
                //     ->numeric()
                //     ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->searchable()
                    ->translateLabel(),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->translateLabel()
                    ->searchable(),
                TextColumn::make('title')
                    ->translateLabel()
                    ->searchable()
                    ->wrap(),
                // TextColumn::make('slug')
                //     ->searchable(),
                // TextColumn::make('price')
                //     ->translateLabel()
                //     ->numeric()
                //     ->suffix(' تومان'),
                // TextColumn::make('discounted_price')
                //     ->translateLabel()
                //     ->numeric()
                //     ->suffix(' تومان'),
                TextColumn::make('stock')
                    ->translateLabel()
                    ->numeric()
                    ->sortable(),
                // TextColumn::make('reserved')
                //     ->numeric()
                //     ->sortable(),
                // TextColumn::make('weight')
                //     ->numeric()
                //     ->sortable(),
                // IconColumn::make('is_active')
                //     ->boolean(),
                // TextColumn::make('deleted_at')
                //     ->dateTime()
                //     ->sortable()
                //     ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->translateLabel()
                    ->dateTime()
                    // ->getStateUsing(fn(Product $prodcut) => jalali($prodcut->created_at))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->translateLabel()
                    ->dateTime()
                    // ->getStateUsing(fn(Product $prodcut) => jalali($prodcut->updated_at))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                // TextColumn::make('affiliate_price')
                //     ->money()
                //     ->sortable(),
                // TextColumn::make('low_stock_count')
                //     ->numeric()
                //     ->sortable(),
                // IconColumn::make('reviews_allowed')
                //     ->boolean(),
                // TextColumn::make('imported_id')
                //     ->searchable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->translateLabel()
                    ->options(ProductType::class),
                TernaryFilter::make('is_active')
                    ->label('فعال بودن')
                    ->trueLabel('فعال')
                    ->falseLabel('غیرفعال')
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make()
            ])
        ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
