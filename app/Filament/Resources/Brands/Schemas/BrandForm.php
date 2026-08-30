<?php

namespace App\Filament\Resources\Brands\Schemas;

use App\Filament\Forms\Components\PhotoPicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BrandForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->translateLabel()
                    ->required(),
                PhotoPicker::make('logo')
                    ->label('لوگو')
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
