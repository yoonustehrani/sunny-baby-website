<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

class SubProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'sub_products';

    protected static ?string $relatedResource = ProductResource::class;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return 'محصولات متغیر';
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->type === ProductType::VARIABLE;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')->required(),
                // ...
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_number')
                    ->label('#')
                    ->rowIndex(),
                TextColumn::make('sku')->label('SKU')->translateLabel(),
                TextColumn::make('title')->label('عنوان'),
                TextColumn::make('price')->translateLabel()->numeric()->suffix(' تومان'),
                ColumnGroup::make('موجودی')->columns([
                    TextColumn::make('stock')->label('انبار')->numeric()->sortable(),
                    TextColumn::make('reserved')->label('رزرو')->numeric()->sortable(),
                ]),
            ])
            ->filters([])
            ->headerActions([
                CreateAction::make()
                    ->label('ایجاد محصول متغیر')
                    ->icon('heroicon-o-plus')
                    ->button()
                    // Inject $record into the closure here:
                    ->url(fn (): string => ProductResource::getUrl('create', [
                        'parent_id' => $this->getOwnerRecord()->getKey(),
                        'type' => ProductType::VARIANT->value,
                    ])),
                // DeleteAction::make()
            ]);

            // ->mutateDataUsing(function (array $data): array {
                    // Force the type attribute
                //     $data['type'] = ProductType::VARIANT;

                //     return $data;
                // }),
    }
}
