<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\Forms\Components\PhotoPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->translateLabel()
                    ->required(),
                Select::make('parent_id')
                    ->relationship(
                        name: 'parent',
                        titleAttribute: 'name',
                        modifyQueryUsing: function(Builder $q, ?Model $record) {
                            if ($record) {
                                $q->where('parent_id', '<>', $record->getKey());
                            }
                        },
                        ignoreRecord: true
                    )
                    ->preload()
                    ->optionsLimit(3)
                    ->searchable()
                    ->label('دسته‌بندی والد‌'),
                PhotoPicker::make('image')
                    ->collection('image')
                    ->label('لوگو')
                    ->columnSpanFull(),
            ]);
    }
}
