<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\AttachAction;
use Filament\Actions\CreateAction;
use Filament\Actions\DetachAction;
use Filament\Forms\Components\Select;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class FeaturedProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'featured_products';

    protected static ?string $title = 'محصولات مرتبط/پیشنهادی';

    protected static ?string $relatedResource = ProductResource::class;

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->type !== ProductType::VARIANT;
    }

    public function table(Table $table): Table
    {
        return $table
            ->headerActions([
                AttachAction::make()
                    ->action(function($data) {
                        $this->getOwnerRecord()->featured_products()->attach($data['recordId']);
                    })
                    ->schema([
                        Select::make('recordId')
                            ->label('انتخاب محصول')
                            ->searchable()
                            ->getSearchResultsUsing(function(string $search) {
                                $query = Product::query()
                                    ->where('id', '<>', $this->getOwnerRecord()->getKey())
                                    ->notVariants();
                                if ($search) {
                                    $query->where('title', 'like', "%{$search}%")
                                        ->orWhere('sku', 'like', "%{$search}%");
                                }
                                return $query->limit(5)->pluck('title', 'id');
                            })
                            ->getOptionLabelUsing(function(?string $state) {
                                if ($state) {
                                    return Product::find($state)?->id;
                                }
                            })
                    ]),
            ])
            ->recordActions([
                DetachAction::make()
            ]);
    }
}
