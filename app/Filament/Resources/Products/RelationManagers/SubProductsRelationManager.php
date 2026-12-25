<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\ProductType;
use App\Filament\Forms\Components\PhotoPicker;
use App\Filament\Resources\Products\ProductResource;
use Filament\Actions\{BulkAction, DeleteAction, EditAction, ForceDeleteAction, RestoreBulkAction};
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\{ColumnGroup, TextColumn};
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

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
                RestoreBulkAction::make(),
                ForceDeleteAction::make(),
            ])
            ->toolbarActions(array_merge($table->getToolbarActions(), [
                BulkAction::make('productsBulkCoverImageEdit')
                    ->label('ویرایش تصویر گروهی')
                    ->color('secondary')
                    ->icon(Heroicon::OutlinedPhoto)
                    ->schema([
                        PhotoPicker::make('cover_image')
                            ->label('تصویر شاخص')
                            ->collection('cover-image')
                            ->dehydrated(true)
                            ->required()
                    ])->action(function(Collection $records, array $data) {
                        $image = $data['cover_image'];
                        
                        DB::transaction(function () use ($image, $records) {
                            foreach ($records as $record) {
                                $record->cover_image()->updateOrCreate(
                                    ['collection' => 'cover-image'],
                                    array_merge(['file_id' => $image['image']['id']], Arr::except($image, ['image']))
                                );
                            }
                        }, 3);

                        Notification::make()
                            ->success()
                            ->body('تغییر تصویر شاخص با موفقیت انجام شد.')
                            ->send();
                    })
            ]));
    }
}
