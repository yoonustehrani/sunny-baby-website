<?php

namespace App\Filament\Resources\AffiliateCommissions\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class AffiliateCommissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('همکار')
                    ->searchable()
                    ->optionsLimit(5)
                    // ->preload()
                    ->relationship('user', 'name')
                    ->disabled()
                    ->required(),
                DatePicker::make('start_date')
                    ->translateLabel()
                    ->jalali()
                    ->required(),
                DatePicker::make('end_date')
                    ->translateLabel()
                    ->jalali()
                    ->required(),
                TextInput::make('amount')
                    ->translateLabel()
                    ->required()
                    ->numeric()
                    ->extraAttributes(['dir' => 'ltr'])
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters(',')
                    ->prefix('تومان'),
                TextInput::make('extras')
                    ->label('کسر / اضافه')
                    ->required()
                    ->numeric()
                    ->extraAttributes(['dir' => 'ltr'])
                    ->mask(RawJs::make('$money($input)'))
                    ->stripCharacters(',')
                    ->prefix('تومان'),
                Textarea::make('notes')
                    ->label('توضیحات')
                    ->columnSpanFull(),
            ]);
    }
}
