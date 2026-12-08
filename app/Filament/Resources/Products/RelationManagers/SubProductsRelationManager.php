<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\ProductType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\ProductFeature;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColumnGroup;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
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
                TextColumn::make('sku')
                    ->placeholder('-')
                    ->label('SKU')
                    ->translateLabel(),
                TextColumn::make('title')->label('عنوان'),
                TextColumn::make('price')
                    ->placeholder('-')
                    ->translateLabel()->numeric()->suffix(' تومان'),
                TextColumn::make('discounted_price')
                    ->placeholder('-')
                    ->translateLabel()->numeric()->suffix(' تومان'),
                TextColumn::make('affiliate_price')
                    ->placeholder('-')
                    ->translateLabel()->numeric()->suffix(' تومان'),
                ColumnGroup::make('موجودی')->columns([
                    TextColumn::make('stock')->label('انبار')->numeric()->sortable(),
                    TextColumn::make('reserved')->label('رزرو')->numeric()->sortable(),
                ]),
            ])
            ->filters([
                TrashedFilter::make()
            ], FiltersLayout::AboveContentCollapsible)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
            ])
            ->headerActions([
                // CreateAction::make()
                //     ->label('ایجاد محصول متغیر')
                //     ->icon('heroicon-o-plus')
                //     ->button()
                //     ->modal()
                    // ->schema([
                    //     Wizard::make([
                    //         Step::make('انتخاب ویژگی')
                    //             ->schema(function() {
                    //                 $parentProduct = $this->getOwnerRecord();
                    //                 $parentProduct->load('features.variables', 'variants.variables');

                    //                 $selected = $parentProduct->variants->map(fn(Product $v) => $v->variables->map(fn($x) => $x->id)->sort()->implode(','))->toArray();

                    //                 $featureMatrix = $parentProduct->variant_features->map(fn(ProductFeature $f) => $f->variables->pluck('label', 'id')->toArray())->toArray();
                                    
                    //                 $valuesCrossJoin = Arr::crossJoin(...$featureMatrix);
                    //                 $keys = array_map(fn($item) => array_map('strVal', Arr::sort(array_keys($item))), $featureMatrix);
                    //                 $keysCrossJoin = Arr::crossJoin(...$keys);
                                    
                    //                 $combination = array_combine(
                    //                     keys: array_map(fn(array $x) => implode(',', $x), $keysCrossJoin),
                    //                     values: array_map(fn(array $x) => implode(' ** ', $x), $valuesCrossJoin)
                    //                 );

                    //                 return [
                    //                     Radio::make('features')
                    //                         ->required()
                    //                         ->columns(count($valuesCrossJoin[0]))
                    //                         ->columnSpanFull()
                    //                         ->disableOptionWhen(fn (string $value): bool => in_array($value, $selected))
                    //                         ->label('ویژگی متغیر')
                    //                         ->options($combination)
                    //                 ];
                    //             })
                    //     ])
                    // ])
                    // ->action(function(array $data) {
                    //     dd($data);
                    // })
                    // ->url(fn (): string => ProductResource::getUrl('create', [
                    //     'parent_id' => $this->getOwnerRecord()->getKey(),
                    //     'type' => ProductType::VARIANT->value,
                    // ]))
                // DeleteAction::make()
            ]);

            // ->mutateDataUsing(function (array $data): array {
                    // Force the type attribute
                //     $data['type'] = ProductType::VARIANT;

                //     return $data;
                // }),
    }
}
