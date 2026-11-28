<?php

namespace App\Filament\Resources\Transactions\Tables;

use App\Enums\TransactionStatus;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class TransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.phone_number')
                    ->translateLabel()
                    ->searchable()
                    ->url(fn ($record) => UserResource::getUrl('view', ['record' => $record->user_id]))
                    ->color('info'),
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
                TextColumn::make('payable')
                    ->label('بابت')
                    ->formatStateUsing(function (Model $record) {
                        $modelResource = filament()->getModelResource($record->payable_type);
                        if ($modelResource && !is_null($record->payable)) {
                            $attr = $modelResource::getRecordTitleAttribute() ?: 'id';
                            return $modelResource::getModelLabel() . ' > ' . $record->payable->{$attr};
                        }
                        return '-';
                    })
                    ->url(fn(Model $record) => filament()->getResourceUrl($record->payable_type, 'view', ['record' => $record->payable_id]))
                    ->color('info'),
                // TextColumn::make('payable_id')
                //     ->numeric()
                //     ->sortable(),
                TextColumn::make('status')
                    ->translateLabel()
                    ->badge(),
                TextColumn::make('paid_at')
                    ->label('تاریخ پرداخت')
                    ->jalaliDateTime()
                    // ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->translateLabel()
                    ->jalaliDateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->translateLabel()
                    ->jalaliDateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->translateLabel()->options(TransactionStatus::class),
            ], layout: FiltersLayout::AboveContent)
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
