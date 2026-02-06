<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('مشخصات')
                    ->translateLabel()
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->translateLabel(),
                        TextEntry::make('phone_number')
                            ->label('Phone Number')
                            ->translateLabel(),
                    ]),
                // Section::make('جزئیات سفارش')
                //     ->columnSpanFull()
                //     ->schema([
                //         RepeatableEntry::make('items')
                //             ->label('User items')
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
