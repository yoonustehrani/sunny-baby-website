<?php

namespace App\Filament\Resources\Discounts\Schemas;

use App\Enums\DiscountMethod;
use App\Enums\DiscountTargetType;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DiscountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('code')
                    ->default(null),
                Select::make('method')
                    ->options(DiscountMethod::class)
                    ->required(),
                Select::make('target')
                    ->options(DiscountTargetType::class)
                    ->required(),
                TextInput::make('value')
                    ->required()
                    ->numeric(),
                TextInput::make('max_discount_amount')
                    ->numeric()
                    ->default(null),
                Toggle::make('is_active')
                    ->required(),
                Toggle::make('is_exclusive')
                    ->required(),
                DateTimePicker::make('activates_at')
                    ->required(),
                DateTimePicker::make('expires_at'),
                TextInput::make('max_usage')
                    ->numeric()
                    ->default(null),
                TextInput::make('max_user_usage')
                    ->numeric()
                    ->default(null),
            ]);
    }
}
