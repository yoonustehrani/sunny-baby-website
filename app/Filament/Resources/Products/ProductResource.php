<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\{CreateProduct, EditProduct, ListProducts, ProductListStats, ProductStats, ViewProduct};
use App\Filament\Resources\Products\RelationManagers\CategoriesRelationManager;
use App\Filament\Resources\Products\RelationManagers\DescriptorsRelationManager;
use App\Filament\Resources\Products\RelationManagers\FeaturedProductsRelationManager;
use App\Filament\Resources\Products\RelationManagers\ReviewsRelationManager;
use App\Filament\Resources\Products\RelationManagers\SubProductsRelationManager;
use App\Filament\Resources\Products\Schemas\{ProductForm, ProductInfolist};
use App\Filament\Resources\Products\Tables\ProductsTable;
use App\Filament\Resources\Products\Widgets\ProductsOverview;
use App\Models\Product;
use App\Traits\TranslatableFilamentModelLabels;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Rmsramos\Activitylog\RelationManagers\ActivitylogRelationManager;
use BackedEnum;
use Override;
use UnitEnum;

class ProductResource extends Resource
{
    use TranslatableFilamentModelLabels;

    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    protected static ?string $recordTitleAttribute = 'title';

    protected static string|UnitEnum|null $navigationGroup = 'فروشگاه';

    protected static ?int $navigationSort = 2;


    public static function form(Schema $schema): Schema
    {
        return ProductForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductsTable::configure($table);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProductInfolist::configure($schema);
    }

    public static function getRelations(): array
    {
        return [
            'variants' => SubProductsRelationManager::class,
            CategoriesRelationManager::class,
            DescriptorsRelationManager::class,
            ActivitylogRelationManager::class,
            FeaturedProductsRelationManager::class,
            ReviewsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'all-stats' => ProductListStats::route('/stats'),
            'edit' => EditProduct::route('/{record}/edit'),
            'view' => ViewProduct::route('/{record}'),
            'stats' => ProductStats::route('/{record}/stats'),
            // 'create-variant' => CreateProductVariant::route('/{record}/variants/create'),
            // 'edit-variant' => EditProductVariant::route('/{parent}/variants/{record}/edit'),
        ];
    }

    #[Override]
    public static function getWidgets(): array
    {
        return [
            ProductsOverview::class
        ];
    }
}
