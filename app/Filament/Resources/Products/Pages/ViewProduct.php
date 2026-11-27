<?php

namespace App\Filament\Resources\Products\Pages;

use App\Enums\ProductType;
use App\Filament\Pages\Analytics\ProductStats;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewProduct extends ViewRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('stats')
                ->label('در فروشگاه')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (Product $record): string => route('products.show', ['slug' => $record->slug]))
                ->openUrlInNewTab()
                ->hidden(fn(Product $record) => $record->type === ProductType::VARIANT),
            Action::make('stats')
                ->label('محصول مادر')
                ->icon(Heroicon::OutlinedEye)
                ->color('gray')
                ->url(fn (Product $record): string => filament()->getResourceUrl($record::class, 'view', ['record' => $record->parent_id]))
                ->visible(fn(Product $record) => $record->type === ProductType::VARIANT),
            Action::make('stats')
                ->label('آمار محصول')
                ->icon(Heroicon::OutlinedChartPie)
                ->color('gray')
                ->url(fn (Product $record): string => ProductStats::getUrl(['productId' => $record->getKey()]))
                ->openUrlInNewTab()
                ->hidden(fn(Product $record) => $record->type === ProductType::VARIANT)
        ];
    }
}
