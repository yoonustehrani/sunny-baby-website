<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Models\Category;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CategoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'categories';

    protected static ?string $relatedResource = CategoryResource::class;

    
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $pageClass === ViewProduct::class;
    }

    public function table(Table $table): Table
    {
        return $table
            ->searchable(false)
            ->headerActions([
                // CreateAction::make(),
            ]);
    }
}
