<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductType;
use App\Models\{Brand, Category, Feature, FeatureVariable, Product};
use Filament\Forms\Components\{TextInput, Toggle, Select, CheckboxList, Radio, Repeater, RichEditor};
use Filament\Schemas\Components\{Grid, Section};
use Filament\Schemas\Components\Utilities\{Get, Set};
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->schema([
            Grid::make([
                'default' => 1,
                'lg' => 6
            ])->schema([
                self::mainColumn($schema)->columnSpan(4),
                self::sideBarSchema()->columnSpan(2)
            ])->columnSpanFull()
        ]);
    }

    protected static function mainColumn(Schema $schema): \Filament\Schemas\Components\Grid
    {
        /**
         * @var \App\Models\Product $record
         */
        $record = $schema->getRecord();

        /**
         * @var \App\Enums\ProductType $productType
         */
        $productType = $record->type;

        $whenVariable = function (Model $record) {
            return $record->type === ProductType::VARIABLE;
        };

        return Grid::make(1)->schema([
            Section::make()->schema([
                TextInput::make('title')
                    ->translateLabel()
                    ->required(fn(Get $get) => $get('type') !== ProductType::VARIANT),
                RichEditor::make('description')->columnSpanFull()
            ])->columns(2),
            Section::make('قیمت گذاری')
                ->hidden($whenVariable)
                ->icon(Heroicon::CurrencyDollar)
                ->schema([
                    TextInput::make('price')
                        ->translateLabel()
                        ->numeric()
                        ->mask(RawJs::make('$money($input)'))
                        ->stripCharacters(',')
                        ->suffix('تومان')
                        ->required(function (Model $record) {
                            return $record->type !== ProductType::VARIABLE;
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
                ])->columns(3),
            Section::make('انبارداری')->icon(Heroicon::ArchiveBox)
                ->schema([
                    TextInput::make('sku')
                        ->label('SKU')
                        ->translateLabel()
                        ->unique(),
                    TextInput::make('stock')
                        ->hidden($whenVariable)
                        ->translateLabel()
                        ->required()
                        ->numeric()
                        ->default(0),
                    TextInput::make('low_stock_count')
                        ->hidden($whenVariable)
                        ->label('موجودی کم')
                        ->required()
                        ->numeric()
                        ->default(1),
                    TextInput::make('weight')
                        ->translateLabel()
                        ->integer()
                        ->suffix('گرم'),
                ])->columns(3),
            self::featuresInputSchema($record)
        ]);
    }

    protected static function featuresInputSchema(Product $record)
    {
        $parentProduct = $record->parent_id ? $record->parent()->first() : null;

        $recordType = $record->type;

        return Section::make('ویژگی‌ها')
            ->schema([
                Repeater::make('features')
                    // ->visible(function (Repeater $component, $state, $record) {
                    //     if (is_null($state)) {
                    //         $component->state($record->default_features);
                    //     }
                    //     return true;
                    // })
                    ->columnSpanFull()
                    ->columns(3)
                    ->label('ویژگی ها')
                    ->hiddenLabel(true)
                    // ->belowLabel('در افزودن ویژگی ها دقت کنید زیرا در مرحله پس از ثبت فقط می توانید متغیرهای ویژگی های انتخاب شده را تغییر دهید.')
                    ->schema([
                        Select::make('feature')
                            ->label('ویژگی')
                            ->options(function (Get $get) {
                                $exceptions = array_unique(array_values(Arr::pluck($get('../..'), 'feature')));
                                $exceptions = array_diff($exceptions, [$get('feature')]);

                                $query = Feature::query();
                                if ($exceptions) {
                                    $query->whereNotIn('id', $exceptions);
                                }
                                return $query->pluck('label', 'id');
                            })
                            ->searchable()
                            ->optionsLimit(3)
                            ->reactive()
                            ->afterStateUpdated(function (callable $set) {
                                $set('variables', null);
                                $set('variable', null);
                            }),

                        Select::make('variable')
                            ->label('متغیر')
                            ->options(function (callable $get) {
                                $featureId = $get('feature');

                                if (!$featureId) {
                                    return [];
                                }

                                return FeatureVariable::query()
                                    ->where('feature_id', $featureId)
                                    ->pluck('label', 'id');
                            })
                            ->searchable()
                            ->hidden(function (callable $get) {
                                return !!$get('use_for_variants');
                            })
                            ->disabled(function (callable $get) {
                                return !$get('feature');
                            }),
                    ])
                    ->reactive()
            ]);



        return Section::make('ویژگی‌ها')
            ->collapsible()
            ->collapsed()
            ->columnSpanFull()
            ->visible($record->type !== ProductType::SIMPLE)
            ->columns(fn() => is_null($parentProduct) ? 1 : 3)
            ->schema(function (Model|null $record, Get $get) use ($parentProduct) {
                $record->load('attribute_options');

                $selected = array_map('strval', $record->attribute_options->pluck('id')->toArray());
                
                switch ($record->type) {
                    case ProductType::VARIABLE:
                        $attrs = $record ? \App\Models\Attribute::whereIn('id', $record->attribute_options->pluck('attribute_id')->unique())->with('options') : \App\Models\Attribute::with('options');
                        return
                            $attrs->get()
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
                                    ->formatStateUsing(fn() => $defaultSelected)
                                    ->columns(4)
                                    ->bulkToggleable()
                                    ->visible(count($options) > 0)
                                    ->searchable();
                            })
                            ->toArray();

                    case ProductType::VARIANT:
                        if (! $parentProduct) {
                            return [];
                        }
                        $parentProduct->load('attribute_options', 'variants.attribute_options');
                        
                        $attrs = \App\Models\Attribute::whereIn('id', $parentProduct->attribute_options->pluck('attribute_id'))->get();

                        return $attrs->map(function ($attr, int $index) use ($parentProduct, $selected) {
                            $options = $parentProduct->attribute_options->where('attribute_id', $attr->id)->pluck('label', 'id');
                            return Radio::make("attribute_options.{$attr->id}")->label($attr->label)->options($options)->formatStateUsing(
                                fn() => $selected ? (
                                    array_values(array_intersect($selected, $options->keys()->toArray()))[0] ?? ''
                                ) : ''
                            )->required();
                        })->toArray();
                }
            });      
    }

    protected static function sideBarSchema(): \Filament\Schemas\Components\Grid
    {
        $hideWhenVariant = function (Model $record) {
            return $record->type === ProductType::VARIANT;
        };
        return Grid::make(1)->schema([
            Section::make('وضعیت')->hidden($hideWhenVariant)
                ->schema([
                    Toggle::make('is_active')->label('نمایش محصول')->belowLabel('وقتی فعال باشد محصول در وبسایت نمایش داده می شود.'),
                    Toggle::make('reviews_allowed')->label('نظرات کاربران')->belowLabel('وقتی فعال باشد کاربران می توانند نظر دهند.')
                ]),
            Section::make('گروه بندی')->hidden($hideWhenVariant)
                ->columns(1)
                ->schema([
                    Select::make('categories')
                        ->required(function (Get $get) {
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
                        ->hiddenJs(function (Get $get) {
                            return $get('type') === ProductType::VARIANT;
                        })
                        ->relationship(
                            name: 'brand',
                            titleAttribute: 'name',
                            // 1. Eager-load the logo relationship to prevent N+1 queries
                            modifyQueryUsing: fn(Builder $query) => $query->with('logo.file'),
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
                                return (
                                    "<div class=\"flex items-center gap-x-3\">
                                        <img src=\"{$logoUrl}\" class=\"size-10 object-contain rounded-md bg-gray-50 dark:bg-gray-400 p-0.5\" alt=\"{$name}\" />
                                        <span class=\"font-lg\">{$name}</span>
                                    </div>"
                                );
                            }

                            return "<span>{$name}</span>";
                        })
                ]),
        ]);
    }
}
