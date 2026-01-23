<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductType;
use App\Models\Product;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label('نوع محصول')
                    ->options(ProductType::class)
                    ->default('S')
                    ->required()
                    ->reactive(),
                Select::make('parent_id')
                    ->relationship('parent', 'title')
                    ->label('محصول والد')
                    ->hiddenJs(function(Get $get) {
                        return $get('type') !== ProductType::VARIANT;
                    })
                    // ->lazy()
                    ->preload()
                    ->optionsLimit(3)
                    ->searchable()
                    ->required(function(Get $get) {
                        return $get('type') === ProductType::VARIANT;
                    }),
                Select::make('brand_id')
                    ->relationship('brand', 'name')
                    ->translateLabel(),
                TextInput::make('sku')
                    ->label('SKU')
                    ->translateLabel()
                    ->unique()
                    ->required(),
                TextInput::make('title')
                    ->translateLabel()
                    ->required(),
                // TextInput::make('slug'),
                // Textarea::make('description')
                //     ->columnSpanFull(),
                TextInput::make('price')
                    ->translateLabel()
                    ->integer()
                    ->suffix('تومان')
                    ->required(function(Get $get) {
                        return $get('type') !== ProductType::VARIABLE;
                    }),
                TextInput::make('discounted_price')
                    ->translateLabel()
                    ->integer()
                    ->prefix('تومان'),
                TextInput::make('stock')
                    ->translateLabel()
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('weight')
                    ->translateLabel()
                    ->integer()
                    ->default(0),
                Toggle::make('is_active')
                    ->required(),
                TextInput::make('affiliate_price')
                    ->numeric()
                    ->prefix('$'),
                TextInput::make('low_stock_count')
                    ->required()
                    ->numeric()
                    ->default(1),
                Toggle::make('reviews_allowed')
                    ->required(),
                TextInput::make('imported_id'),
            ]);
    }
}
