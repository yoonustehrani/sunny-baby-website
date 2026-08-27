<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewProduct extends ViewRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('stats')
                ->label('آمار محصول')
                ->color('gray')
                ->url(fn (Product $record): string => filament()->getResourceUrl($record::class, 'stats', ['record' => $record]))
                ->hidden(fn(Product $record) => $record->type === ProductType::VARIANT)
        ];
    }
}
