<?php

namespace App\Filament\Resources\Transactions\Tables;

use App\Enums\TransactionStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.phone_number')
                    ->translateLabel()
                    ->searchable(),
                    // ->url(fn ($record) => route(
                    //     'filament.admin.resources.users.edit',
                    //     $record->user
                    // ))
                    // ->openUrlInNewTab(),
                TextColumn::make('tracking_code')
                    ->translateLabel()
                    ->searchable(),
                TextColumn::make('method')
                    ->label('روش پرداخت')
                    ->formatStateUsing(fn ($state, $record) => $state ? $record->getGateWay()->getName() : '-'),
                    // ->searchable(),
                TextColumn::make('amount')
                    ->translateLabel()
                    ->numeric()
                    ->suffix(' تومان')
                    ->sortable(),
                // TextColumn::make('payable_type')
                //     ->searchable(),
                // TextColumn::make('payable_id')
                //     ->numeric()
                //     ->sortable(),
                TextColumn::make('status')
                    ->translateLabel()
                    ->badge(),
                TextColumn::make('paid_at')
                    ->label('تاریخ پرداخت')
                    ->formatStateUsing(fn ($state) => $state ? jalali($state) . ' ' . $state->format('H:i') : '-')
                    // ->dateTime()
                    ->sortable(),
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
                SelectFilter::make('status')->translateLabel()->options(TransactionStatus::class),
            ], layout: FiltersLayout::AboveContent)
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
