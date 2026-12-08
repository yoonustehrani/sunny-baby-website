<?php

namespace App\Filament\Resources\Features\Tables;

use App\Enums\OptionContentType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\{CheckboxColumn, TextColumn};
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class FeaturesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row')
                    ->rowIndex()
                    ->translateLabel(),
                TextColumn::make('label')->label('عنوان')->searchable(),
                TextColumn::make('option_content_type')
                    ->label('نوع محتوای متغیرها')
                    ->badge(),
                CheckboxColumn::make('can_be_filtered')
                    ->disabled()
                    ->label('فیلتر فروشگاه؟')
            ])
            ->filters([
                SelectFilter::make('option_content_type')
                    ->label('نوع محتوای متغیرها')
                    ->options(OptionContentType::class)
            ])
            ->recordActions([
                ViewAction::make(),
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
