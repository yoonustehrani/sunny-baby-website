<?php

namespace App\Filament\Resources\Reviews\Tables;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Review;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class ReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('نام')
                    ->searchable(),
                TextColumn::make('user.phone_number')
                    ->label('کاربر')
                    ->url(fn(Review $record) => UserResource::getUrl('view', ['record' => $record->user_id]))
                    ->color('info'),
                TextColumn::make('product.title')
                    ->label('محصول')
                    ->url(fn(Review $record) => ProductResource::getUrl('view', ['record' => $record->product_id]))
                    ->color('info'),
                IconColumn::make('is_buyer')
                    ->label('خریدار')
                    ->boolean(),
                TextColumn::make('rating')
                    ->label('امتیاز')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_approved')
                    ->label('تایید شده')
                    ->boolean(),
                TextColumn::make('deleted_at')
                    ->jalaliDateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->jalaliDateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->jalaliDateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TrashedFilter::make()
            ])
            ->recordUrl(null)
            ->recordAction('view')
            ->recordActions([
                ViewAction::make('view')
                    ->modal(),
                EditAction::make(),
                Action::make('approve')
                    ->label('تایید')
                    ->icon(Heroicon::Check)
                    ->action(fn(Review $record) => $record->update(['is_approved' => true]))
                    ->hidden(fn(Review $record) => $record->is_approved),
                DeleteAction::make(),
                // EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
