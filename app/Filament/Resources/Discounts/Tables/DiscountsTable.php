<?php

namespace App\Filament\Resources\Discounts\Tables;

use App\Enums\DiscountMethod;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DiscountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('نام')
                    ->searchable(),
                TextColumn::make('code')
                    ->label('کد تخفیف')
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
                    ->badge()
                    ->searchable(),
                TextColumn::make('value')
                    ->label('مقدار تخفیف')
                    ->formatStateUsing(function(Model $record, string $state) {
                        return $record->method === DiscountMethod::PERCENTAGE
                            ? $state . '%'
                            : format_price($state);
                    })
                    ->sortable(),
                // TextColumn::make('max_discount_amount')
                //     ->numeric()
                //     ->sortable(),
                // IconColumn::make('is_active')
                //     ->boolean(),
                IconColumn::make('is_exclusive')
                    ->boolean(),
                TextColumn::make('activates_at')
                    ->dateTime()
                    ->sortable()
                    ->jalaliDateTime(),
                TextColumn::make('usages_count')
                    ->label('تعداد استفاده')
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
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
