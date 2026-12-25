<?php

namespace App\Filament\Resources\Discounts\Tables;

use App\Enums\DiscountMethod;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DiscountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('#')
                    ->rowIndex(),
                TextColumn::make('name')
                    ->label('نام')
                    ->toggleable()
                    ->searchable(),
                TextColumn::make('code')
                    ->label('کد تخفیف')
                    ->toggleable()
                    ->placeholder('-')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('کپی شد')
                    ->copyMessageDuration(2000)
                    ->icon('heroicon-m-clipboard-document')
                    ->iconPosition('after'),
                // TextColumn::make('method')
                //     ->badge()
                //     ->searchable(),
                TextColumn::make('target')
                    ->label('آیتم تخفیف')
                    ->toggleable()
                    ->badge()
                    ->searchable(),
                TextColumn::make('value')
                    ->label('مقدار تخفیف')
                    ->toggleable()
                    ->formatStateUsing(function(Model $record, string $state) {
                        return $record->method === DiscountMethod::PERCENTAGE
                            ? $state . '%'
                            : format_price($state);
                    })
                    ->sortable(),
                // TextColumn::make('max_discount_amount')
                //     ->numeric()
                //     ->sortable(),
                IconColumn::make('is_active')
                    ->label('فعال')
                    ->toggleable()
                    ->boolean(),
                IconColumn::make('auto_apply')
                    ->label('خودکار')
                    ->toggleable()
                    ->boolean(),
                IconColumn::make('is_exclusive')
                    ->label('انحصاری')
                    ->toggleable()
                    ->boolean(),    
                TextColumn::make('usages_count')
                    ->label('تعداد استفاده')
                    ->toggleable()
                    ->counts('usages')
                    ->formatStateUsing(function(Model $record, int $state) {
                        if ($record->max_usage) {
                            return "{$state} از {$record->max_usage}";
                        }
                        return "{$state} از ∞";
                    }),
                // TextColumn::make('expires_at')
                //     ->dateTime()
                //     ->sortable(),
                // TextColumn::make('max_usage')
                //     ->numeric()
                //     ->sortable(),
                // TextColumn::make('max_user_usage')
                //     ->numeric()
                //     ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make()
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
