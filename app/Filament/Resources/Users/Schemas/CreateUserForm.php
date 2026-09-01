<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRoleType;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;

class CreateUserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('اطلاعات پایه')
                    ->schema([
                        TextInput::make('name')->translateLabel()->required(),
                        TextInput::make('phone_number')
                            ->label(__('Phone Number'))
                            ->tel()
                            ->required(),
                    ]),

                Section::make('دسترسی')
                    ->schema([
                        Select::make('role_type')
                            ->translateLabel()
                            ->options(UserRoleType::class)
                            ->default('CU')
                            ->required()    
                            ->reactive(),

                        Select::make('roles')
                            ->label('سطح دسترسی ادمین')
                            ->visible(fn(Get $get) => $get('role_type') === UserRoleType::ADMIN)
                            ->relationship('roles', 'name')
                            ->multiple()
                            ->preload()
                            ->searchable(),
                    ]),

                Section::make('مالی')
                    ->schema([
                        TextInput::make('credit')
                        ->translateLabel()
                        ->required()
                        ->mask(RawJs::make('$money($input)'))
                        ->stripCharacters(',')
                        // ->numeric()
                        ->default(0),
                    ]),

                Section::make('اطلاعات ورود')
                    ->schema([
                        TextInput::make('email')
                            ->label('Email')
                            ->translateLabel()
                            ->email()
                            ->required(fn(Get $get) => $get('role_type') === UserRoleType::ADMIN)
                            ->visible(fn(Get $get) => $get('role_type') === UserRoleType::ADMIN)
                            ->autocomplete(false),
                            // DateTimePicker::make('email_verified_at'),
                        TextInput::make('password')
                            ->translateLabel()
                            ->password()
                            ->required()
                            ->autocomplete(false),
                    ])->visible(fn(Get $get) => $get('role_type') !== UserRoleType::CUSTOMER),
            ]);
    }
}
