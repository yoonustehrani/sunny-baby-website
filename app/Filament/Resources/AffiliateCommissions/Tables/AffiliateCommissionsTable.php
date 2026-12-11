<?php

namespace App\Filament\Resources\AffiliateCommissions\Tables;

use App\Filament\Resources\AffiliateCommissions\AffiliateCommissionResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\AffiliateCommission;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;

class AffiliateCommissionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(function($query) {
                $query
                    ->select('*')
                    ->addSelect(DB::raw('(amount + extras) as total'));
            })
            ->columns([
                TextColumn::make('row')
                    ->translateLabel()
                    ->rowIndex(),
                TextColumn::make('user.name')
                    ->label('همکار')
                    ->icon(Heroicon::User)
                    ->url(fn(AffiliateCommission $record) => UserResource::getUrl('view', ['record' => $record->user_id]))
                    ->color('secondary')
                    ->searchable(),
                TextColumn::make('start_date')
                    ->label('تاریخ شروع')
                    ->jalaliDate()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label('تاریخ پایان')
                    ->jalaliDate()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('مبلغ')
                    ->numeric()
                    ->suffix(' تومان')
                    ->sortable(),
                TextColumn::make('extras')
                    ->label('اضافات و کسورات')
                    ->numeric()
                    ->suffix(' تومان')
                    ->sortable(),
                TextColumn::make('total')
                    ->label('مجموع')
                    ->numeric()
                    ->suffix(' تومان')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->jalaliDateTime()
                    ->translateLabel()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->jalaliDateTime()
                    ->translateLabel()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
