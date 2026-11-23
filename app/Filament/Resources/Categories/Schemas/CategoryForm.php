<?php

namespace App\Filament\Resources\Categories\Schemas;

use App\Filament\Forms\Components\PhotoPicker;
use App\Models\Category;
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
                    ->options(function(?Category $record) {
                        $categories = Category::query()
                            ->when(!is_null($record), function ($q) use($record) {
                                $q->where('id', $record->getKey())->where('parent_id', '<>', $record->getKey());
                            })
                            ->get();
                        return flattenCategoryTree(buildCategoryTree($categories->toArray()));
                    })
                    ->searchable()
                    ->label('دسته‌بندی والد‌'),
                PhotoPicker::make('image')
                    ->collection('image')
                    ->label('لوگو')
                    ->columnSpanFull(),
            ]);
    }
}
