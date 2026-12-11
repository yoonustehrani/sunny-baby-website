<?php

namespace App\Filament\Resources\AffiliateCommissions\Schemas;

use App\Enums\UserRoleType;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Livewire\UserOrdersTable;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Tables\Table;

class NewCommissionForm
{
    public static function configure(Schema $schema)
    {
        return $schema->schema([
            Section::make([
                Select::make('user_id')
                    ->label('همکار')
                    ->searchable()
                    ->optionsLimit(5)
                    ->preload()
                    ->relationship('user', 'name', modifyQueryUsing: function($query) {
                        $query->where('role_type', UserRoleType::AFFILIATE);
                    })
                    ->live()
                    ->required(),
                DatePicker::make('start_date')
                    ->translateLabel()
                    ->required()
                    ->live()
                    ->jalali(),
                DatePicker::make('end_date')
                    ->translateLabel()
                    ->required()
                    ->live()
                    ->jalali(),
            ])->columns(3),
            Section::make()
            ->schema(function(Get $get) {
                if (
                    blank($get('user_id') ?? null) || blank($get('start_date') ?? null) || blank($get('end_date') ?? null)
                ) {
                    return [];
                }
                $results = get_user_orders_count_and_sum($get('user_id'), $get('start_date'), $get('end_date'));
                return [
                    TextEntry::make('orders_count')
                        ->label('تعداد سفارش های موفق')
                        ->state(fn() => $results->orders_count)
                        ->suffix(' عدد'),
                    TextEntry::make('total_paid_sum')
                        ->label('مجموع پرداختی')
                        ->state(fn() => $results->total_paid_sum)
                        ->numeric()
                        ->suffix(' تومان'),
                    TextEntry::make('placeholder')->hiddenLabel(),
                    TextInput::make('percentage')
                        ->label('درصد پورسانت')
                        ->hint('مبنای محاسبه پورسانت')
                        ->numeric()
                        ->minValue(1)
                        ->maxValue(100)
                        ->default(5)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function($state, Set $set) use($results) {
                            $set('amount', calculate_commission($state, $results->total_paid_sum));
                        })
                        ->saved(false),
                    TextInput::make('amount')
                        ->label('پورسانت')
                        ->default(fn(Get $get) => calculate_commission($get('percentage'), $results->total_paid_sum))
                        ->numeric()
                        ->prefix(' تومان')
                        ->minValue(0)
                        ->integer()
                        ->required()
                        ->extraAttributes(['dir' => 'ltr'])
                        ->mask(RawJs::make('$money($input)'))
                        ->stripCharacters(','),
                    TextInput::make('extras')
                        ->label('کسر / اضافه')
                        ->default(0)
                        ->required()
                        ->numeric()
                        ->prefix(' تومان')
                        ->integer()
                        ->extraAttributes(['dir' => 'ltr'])
                        ->mask(RawJs::make('$money($input)'))
                        ->stripCharacters(','),
                    Textarea::make('notes')
                        ->label('توضیحات')
                        ->columnSpan(2)
                ];
            })
            ->hidden(fn(Get $get) => blank($get('user_id') ?? null) || blank($get('start_date') ?? null) || blank($get('end_date') ?? null))
            ->columns(3)
        ])->columns(1);
    }
}