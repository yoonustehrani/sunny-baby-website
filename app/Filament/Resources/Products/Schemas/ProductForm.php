<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Category;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components(
                Wizard::make([
                    // Step 1
                    Step::make('نوع محصول')
                        ->schema([
                            Select::make('type')
                                ->label('نوع محصول')
                                ->options(ProductType::class)
                                ->default('S')
                                ->required()
                                ->disabled(fn(Model|null $record) => $record->id)
                                ->reactive(),
                            Select::make('parent_id')
                                ->relationship('parent', 'title')
                                ->disabled(fn(Model|null $record) => $record->id)
                                ->label('محصول والد')
                                ->hiddenJs(function(Get $get) {
                                    return $get('type') !== ProductType::VARIANT;
                                })
                                // ->lazy()
                                ->preload()
                                ->optionsLimit(3)
                                ->searchable()
                                ->required(function(Get $get) {
                                    return $get('type') === ProductType::VARIANT;
                                }),
                            Section::make('ویژگی‌ها')
                                ->columnSpanFull()
                                ->visible(fn (Get $get) => $get('type') === ProductType::VARIABLE)
                                ->schema(function (Model|null $record) {
                                    $selected = [];

                                    if ($record) {
                                        $record->load('attribute_options');
                                        // 1. Cast selected IDs to strings
                                        $selected = array_map('strval', $record->attribute_options->pluck('id')->toArray());
                                    }

                                    return \App\Models\Attribute::with('options')
                                        ->get()
                                        ->map(function ($attribute) use ($selected) {
                                            // Ensure options array uses string keys
                                            $options = $attribute->options->pluck('label', 'id')->toArray();
                                            
                                            // Get attribute option IDs as strings
                                            $attributeOptionIds = array_map('strval', array_keys($options));
                                            $defaultSelected = array_values(array_intersect($attributeOptionIds, $selected));

                                            return CheckboxList::make("attribute_options.{$attribute->id}")
                                                ->label($attribute->label)
                                                ->options($options)
                                                // 2. Use formatStateUsing() to explicitly hydrate state on EDIT
                                                ->formatStateUsing(fn () => $defaultSelected)
                                                ->columns(4)
                                                ->bulkToggleable()
                                                ->visible(count($options) > 0)
                                                ->searchable();
                                        })
                                        ->toArray();
                                }),
                        ])->columns(2),
                    // Step 2
                    Step::make('مشخصات کلی')
                        ->schema([
                            TextInput::make('title')
                                ->translateLabel()
                                ->required(),
                            TextInput::make('sku')
                                ->label('SKU')
                                ->translateLabel()
                                ->unique()
                                ->required(),
                        ])
                        ->columns(2),
                    // Step 2.5
                    Step::make('دسته بندی')
                        ->hidden(function(Get $get) {
                            return $get('type') === ProductType::VARIANT;
                        })
                        ->schema([
                            Select::make('categories')
                                ->required(function(Get $get) {
                                    return $get('type') !== ProductType::VARIANT;
                                })
                                ->relationship(
                                    name: 'categories',
                                    titleAttribute: 'name',
                                    // modifyQueryUsing: fn (Builder $query) => $query->with('parent.parent'),
                                )
                                ->multiple() // Required to select multiple categories
                                ->live()     // Listens for updates live
                                ->afterStateUpdated(function (?array $state, Set $set) {
                                    if (empty($state)) {
                                        return;
                                    }

                                    $allCategoryIds = collect($state);

                                    // Fetch selected categories and gather their ancestors
                                    $categories = Category::with('parent')->whereIn('id', $state)->get();

                                    foreach ($categories as $category) {
                                        $allCategoryIds = $allCategoryIds->merge($category->getAncestorIds());
                                    }

                                    // Apply deduplicated IDs back to the field
                                    $set('categories', $allCategoryIds->unique()->values()->toArray());
                                })
                                ->label('دسته بندی ها')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->createOptionForm([
                                    TextInput::make('name')
                                        ->label('نام دسته')
                                        ->required()
                                        ->maxLength(255),

                                    Select::make('parent_id')
                                        ->label('دسته والد')
                                        ->relationship('parent', 'name')
                                        ->searchable()
                                        ->nullable()
                                        ->placeholder('دسته اصلی (بدون والد)')
                                        ->optionsLimit(5)
                                        ->preload(),
                                ])
                                // 2. Custom modal title (optional)
                                ->createOptionModalHeading('ایجاد دسته بندی جدید'),

                            Select::make('brand_id')
                                ->hiddenJs(function(Get $get) {
                                    return $get('type') === ProductType::VARIANT;
                                })
                                ->relationship(
                                    name: 'brand',
                                    titleAttribute: 'name',
                                    // 1. Eager-load the logo relationship to prevent N+1 queries
                                    modifyQueryUsing: fn (Builder $query) => $query->with('logo.file'),
                                )
                                ->translateLabel()
                                ->searchable()
                                ->preload()
                                ->optionsLimit(5)
                                ->allowHtml() // 2. Enable HTML rendering in dropdown options
                                ->getOptionLabelFromRecordUsing(function (Brand $record): string {
                                    // 3. Resolve logo URL (adjust property based on your Logo model setup)
                                    $logoUrl = $record->logo ? $record->logo->file->thumbnail_url : null;
                                    $name = e($record->name); // Escape record name to prevent XSS

                                    if ($logoUrl) {
                                        return "
                                            <div class=\"flex items-center gap-x-3\">
                                                <img src=\"{$logoUrl}\" class=\"size-10 object-contain rounded-md bg-gray-50 dark:bg-gray-400 p-0.5\" alt=\"{$name}\" />
                                                <span class=\"font-lg\">{$name}</span>
                                            </div>
                                        ";
                                    }

                                    return "<span>{$name}</span>";
                                })
                            ]),
                    Step::make('قیمت گذاری و انبار')
                        ->schema([
                            Section::make('قیمت گذاری')
                                ->schema([
                                    TextInput::make('price')
                                        ->translateLabel()
                                        ->numeric()
                                        ->mask(RawJs::make('$money($input)'))
                                        ->stripCharacters(',')
                                        ->suffix('تومان')
                                        ->required(function(Get $get) {
                                            return $get('type') !== ProductType::VARIABLE;
                                        }),
                                    TextInput::make('discounted_price')
                                        ->translateLabel()
                                        ->numeric()
                                        ->mask(RawJs::make('$money($input)'))
                                        ->stripCharacters(',')
                                        ->suffix('تومان'),
                                    TextInput::make('affiliate_price')
                                        ->label('قیمت همکار')
                                        ->numeric()
                                        ->mask(RawJs::make('$money($input)'))
                                        ->stripCharacters(',')
                                        ->suffix('تومان'),
                                ])
                                ->columns(3)
                                ->columnSpanFull(),
                            Section::make('انبارداری')
                                ->schema([
                                    TextInput::make('stock')
                                        ->translateLabel()
                                        ->required()
                                        ->numeric()
                                        ->default(0),
                                    TextInput::make('low_stock_count')
                                        ->label('موجودی کم')
                                        ->required()
                                        ->numeric()
                                        ->default(1),
                                    TextInput::make('weight')
                                        ->translateLabel()
                                        ->integer()
                                        ->suffix('گرم'),
                                ])
                                ->columns(3)
                                ->columnSpanFull()
                        ])
                        ->columns(2)
                ])
            )->columns(1);
            // ->components([
                // // TextInput::make('slug'),
                // // Textarea::make('description')
                // //     ->columnSpanFull(),
                // Toggle::make('reviews_allowed')
                //     ->label('کامنت مجاز است؟')
                //     ->default(true)
                //     ->required(),
                // Toggle::make('is_active')
                //     ->label('فعال است؟')
                //     ->default(true)
                //     ->required(),
                // // TextInput::make('imported_id'),
    }
}
