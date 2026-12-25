<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRoleType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->translateLabel(),
                TextColumn::make('phone_number')
                    ->label('Phone Number')
                    ->searchable()
                    ->translateLabel(),
                // TextColumn::make('phone_number_verified_at')
                //     ->dateTime()
                //     ->sortable(),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->translateLabel(),
                // TextColumn::make('email_verified_at')
                //     ->dateTime()
                //     ->sortable(),
                TextColumn::make('credit')
                    ->numeric()
                    ->getStateUsing(fn(Model $record) => format_price($record->credit))
                    ->sortable()
                    ->translateLabel(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->translateLabel()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->translateLabel()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('role_type')
                    ->badge()
                    ->searchable()
                    ->translateLabel(),
            ])
            ->filters([
                SelectFilter::make('role_type')->translateLabel()->options(UserRoleType::class),
                TrashedFilter::make()
            ], layout: FiltersLayout::AboveContent)
            ->recordActions([
                EditAction::make(),
                ViewAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make()
                ]),
            ]);
    }
}
