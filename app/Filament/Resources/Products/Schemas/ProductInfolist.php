<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('محصول')
                    ->translateLabel()
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('title')
                            ->translateLabel(),
                            // ->numeric(),
                        TextEntry::make('type')
                            ->translateLabel()
                            ->badge(),
                        // TextEntry::make('mutable_until')
                        //     ->dateTime()
                        //     ->placeholder('-'),
                        // TextEntry::make('subtotal')
                        //     ->translateLabel()
                        //     ->numeric(),
                        // TextEntry::make('total_discount')
                        //     ->label('Total Discount')
                        //     ->translateLabel()
                        //     ->numeric(),
                        // TextEntry::make('total')
                        //     ->translateLabel()
                        //     ->numeric(),
                        // TextEntry::make('total_paid')
                        //     ->label('Total Paid')
                        //     ->translateLabel()
                        //     ->numeric(),
                        // TextEntry::make('deleted_at')
                        //     ->translateLabel()
                        //     ->dateTime()
                        //     ->visible(fn (Product $record): bool => $record->trashed()),
                        TextEntry::make('created_at')
                            ->translateLabel()
                            ->formatStateUsing(fn ($state) => $state ? jalali($state) : '-'),
                        TextEntry::make('updated_at')
                            ->translateLabel()
                            ->formatStateUsing(fn ($state) => $state ? jalali($state) : '-'),
                        // TextEntry::make('type')
                        //     ->label('توسط')
                        //     ->badge(),
                    ]),
                // Section::make('جزئیات سفارش')
                //     ->columnSpanFull()
                //     ->schema([
                //         RepeatableEntry::make('items')
                //             ->label('Product items')
                //             ->translateLabel()
                //             ->schema([
                //                 TextEntry::make('product.title')->label('Product'),
                //                 TextEntry::make('unit_price')
                //                     ->translateLabel()
                //                     ->getStateUsing(fn(Model $record) => format_price($record->unit_price)),
                //                 TextEntry::make('quantity')->translateLabel(),
                //             ])
                //             ->columns(3),
                //     ]),
            ]);
    }
}
