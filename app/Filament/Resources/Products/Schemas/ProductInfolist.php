<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductType;
use App\Filament\Resources\Brands\BrandResource;
use App\Models\Product;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(6)
                    ->schema([
                        self::mainColumn()->columnSpan(4),
                        self::sideBar()->columnSpan(2)
                    ])->columnSpanFull()
            ]);
    }

    protected static function mainColumn(): Grid
    {
        return Grid::make(1)
            ->schema([
                Section::make()
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('title')
                            ->translateLabel(),
                        IconEntry::make('is_active')
                            ->label('نمایش در سایت')
                            ->boolean(),
                        TextEntry::make('type')
                            ->translateLabel()
                            ->badge(),
                        TextEntry::make('brand.name')
                            ->label('نام برند')
                            ->placeholder('-'),
                            // ->url(fn(Product $record) => BrandResource::getUrl('view', ['record' => $record->brand_id])),
                        TextEntry::make('parent.title')
                            ->label('محصول مادر')
                            ->icon(Heroicon::Link)
                            ->color('primary')
                            ->url(fn(Product $record) => filament()->getResourceUrl(Product::class, 'view', ['record' => $record->parent_id]))
                            ->color('info')
                            ->visible(fn(Model $record) => $record->type === ProductType::VARIANT),
                        TextEntry::make('variants_count')
                            ->label('تعداد متغیرها')
                            ->counts('variants')
                            ->translateLabel()
                            ->visible(fn(Model $record) => $record->type === ProductType::VARIABLE),
                        TextEntry::make('stock')
                            ->translateLabel(),
                        TextEntry::make('reserved')
                            ->label('موجودی رزرو')
                            ->translateLabel()
                            ->visible(fn(Model $record) => $record->type !== ProductType::VARIABLE),
                        // TextEntry::make('subtotal')
                        //     ->translateLabel()
                        //     ->numeric(),
                        // TextEntry::make('total_discount')
                        //     ->label('Total Discount')
                        //     ->translateLabel()
                        //     ->numeric(),
                        // TextEntry::make('total')
                        //     ->translateLabel()
                        //     ->numeric(),
                        // TextEntry::make('total_paid')
                        //     ->label('Total Paid')
                        //     ->translateLabel()
                        //     ->numeric(),
                        TextEntry::make('deleted_at')
                            ->translateLabel()
                            ->jalaliDateTime()
                            ->visible(fn (Product $record): bool => $record->trashed()),
                        TextEntry::make('created_at')
                            ->translateLabel()
                            ->jalaliDateTime(),
                        TextEntry::make('updated_at')
                            ->translateLabel()
                            ->jalaliDateTime(),
                        // TextEntry::make('type')
                        //     ->label('توسط')
                        //     ->badge(),
                    ]),
                Section::make('توضیحات')
                    ->icon(Heroicon::Pencil)
                    ->schema([
                        TextEntry::make('description')
                            ->html()
                            ->hiddenLabel()
                    ])
            ]);
    }
    protected static function sideBar(): Grid
    {
        return Grid::make(1)
            ->schema([
                Section::make('تصویر شاخص')
                    ->schema([
                        ImageEntry::make('cover_image.file.thumbnail_url')
                            ->hiddenLabel()
                            ->placeholder('تنظیم نشده است.')
                            ->visible(fn(Model $record) => $record->type === ProductType::VARIANT),
                        RepeatableEntry::make('cover_images')
                            ->hiddenLabel()
                            ->schema([
                                ImageEntry::make('file.url')
                                    ->placeholder('تصویری تنظیم نشده است.')
                                    ->hiddenLabel()
                                    ->alignCenter()
                                    ->columnSpan(1)
                            ])
                            ->visible(fn(Model $record) => $record->type !== ProductType::VARIANT),
                    ]),
                Section::make('قیمت گذاری')
                    ->icon(Heroicon::CurrencyDollar)
                    ->columnSpanFull()
                    ->columns(1)
                    ->schema([
                        TextEntry::make('price')
                            ->translateLabel()
                            ->numeric()
                            ->suffix(' تومان'),
                        TextEntry::make('affiliate_price')
                            ->translateLabel()
                            ->numeric()
                            ->suffix(' تومان'),
                        TextEntry::make('discounted_price')
                            ->translateLabel()
                            ->numeric()
                            ->suffix(' تومان')
                            ->placeholder('تعیین نشده')
                    ])
                    ->visible(fn(Model $record) => $record->type !== ProductType::VARIABLE),
            ]);
    }
}
