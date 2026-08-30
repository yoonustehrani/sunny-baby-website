<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use App\Enums\DiscountMethod;
use App\Filament\Resources\Discounts\DiscountResource;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DiscountsRelationManager extends RelationManager
{
    protected static string $relationship = 'discounts';

    protected static ?string $relatedResource = DiscountResource::class;

    public function table(Table $table): Table
    {
        return $table
            ->headerActions([
                // CreateAction::make(),
            ])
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
                TextColumn::make('target')
                    ->label('آیتم تخفیف')
                    ->badge()
                    ->searchable(),
                TextColumn::make('value')
                    ->label('تخفیف اسمی')
                    ->formatStateUsing(function(Model $record, string $state) {
                        return $record->method === DiscountMethod::PERCENTAGE
                            ? $state . '%'
                            : format_price($state);
                    })
                    ->sortable(),
                TextColumn::make('pivot.total')
                    ->label('تخفیف اعمال شده')
                    ->numeric()
                    ->suffix(' تومان')
            ])
            ->recordUrl(
                fn ($record) => DiscountResource::getUrl('view', ['record' => $record])
            );
    }
}
