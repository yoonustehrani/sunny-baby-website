<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductType;
use App\Filament\Forms\Components\PhotoPicker;
use App\Models\{Brand, Category, Descriptor, Feature, FeatureVariable, Product, ProductFeature};
use Filament\Forms\Components\{TextInput, Toggle, Select, CheckboxList, Radio, Repeater, RichEditor};
use Filament\Schemas\Components\{Grid, Section};
use Filament\Schemas\Components\Utilities\{Get, Set};
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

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
                self::sideBarSchema($schema)->columnSpan(2)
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
                Select::make('parent_id')
                    ->relationship('parent', 'title')
                    ->hidden(fn() => $productType !== ProductType::VARIANT)
                    ->label('محصول والد')
                    ->preload()
                    ->optionsLimit(3)
                    ->searchable()
                    ->required()
                    ->reactive(),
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
                        ->label('حداقل موجودی')
                        ->numeric(),
                    TextInput::make('weight')
                        ->translateLabel()
                        ->integer()
                        ->suffix('گرم')
                        ->visible(fn(Product $record) => $record->type !== ProductType::VARIABLE)
                ])->columns(3),
            self::featuresInputSchema($record),
            Section::make([
                PhotoPicker::make('gallery')
                    ->label('گالری')
                    ->collection('gallery')
                    ->multiple()
            ])->hidden($productType === ProductType::VARIANT)
        ]);
    }

    protected static function featuresInputSchema(Product $record)
    {
        if ($record->type === ProductType::VARIANT) {
            return null;
        }

        $parentProduct = $record->parent;

        return Section::make()
            ->columnSpanFull()
            ->schema(function (Model|null $record, Get $get) use ($parentProduct) {
                if (! $parentProduct) {
                    $parentProduct = Product::find($get('parent_id'));
                }

                switch ($record->type) {
                    case ProductType::VARIABLE:
                    case ProductType::SIMPLE:
                        return [
                            Repeater::make('features')
                            ->defaultItems(0)
                            ->columnSpanFull()
                            ->columns(3)
                            ->label('ویژگی ها')
                            // ->belowLabel('در افزودن ویژگی ها دقت کنید زیرا در مرحله پس از ثبت فقط می توانید متغیرهای ویژگی های انتخاب شده را تغییر دهید.')
                            ->schema([
                                Toggle::make('use_for_variants')
                                    ->label('استفاده برای محصولات متغیر')
                                    ->belowContent('وقتی روشن باشد محصولات متغیر زیرمجموعه این محصول بر مبنای این ویژگی تعریف می شوند.')
                                    ->columnSpanFull()
                                    ->afterStateUpdated(function (callable $set) {
                                        $set('variables', null);
                                        $set('variable', null);
                                    })
                                    ->hidden($record->type === ProductType::SIMPLE),

                                Select::make('feature')
                                    ->label('ویژگی')
                                    ->options(function(Get $get) {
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

                                Select::make('variables')
                                    ->multiple()
                                    ->label('متغیرها')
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
                                        return !!!$get('use_for_variants');
                                    })
                                    ->disabled(function (callable $get) {
                                        return !$get('feature');
                                    }),
                            ])
                            ->reactive()
                        ];
                    case ProductType::VARIANT:
                        
                        if (! $parentProduct) {
                            return [];
                        }

                        $parentProduct->load('features.variables', 'variants.variables');

                        $selected = $parentProduct->variants->map(fn(Product $v) => $v->variables->map(fn($x) => $x->id)->sort()->implode(','))->toArray();

                        $featureMatrix = $parentProduct->variant_features->map(fn(ProductFeature $f) => $f->variables->pluck('label', 'id')->toArray())->toArray();
                        
                        $valuesCrossJoin = Arr::crossJoin(...$featureMatrix);
                        $keys = array_map(fn($item) => array_map('strVal', Arr::sort(array_keys($item))), $featureMatrix);
                        $keysCrossJoin = Arr::crossJoin(...$keys);
                        
                        $combination = array_combine(
                            keys: array_map(fn(array $x) => implode(',', $x), $keysCrossJoin),
                            values: array_map(fn(array $x) => implode(' ** ', $x), $valuesCrossJoin)
                        );

                        return [
                            Radio::make('features')
                                ->required()
                                ->columns(count($valuesCrossJoin[0]))
                                ->columnSpanFull()
                                ->disableOptionWhen(fn (string $value): bool => in_array($value, $selected))
                                ->label('ویژگی متغیر')
                                ->options($combination)
                        ];
                }
            });
        // $static_features = $record->features()->where('use_for_variants', true)->get()->pluck('feature_id')->toArray();

        return Section::make('ویژگی‌ها')
            ->schema([
                Repeater::make('features')
                    ->columnSpanFull()
                    ->columns(3)
                    ->label('ویژگی ها')
                    ->hiddenLabel(true)
                    ->belowLabel('فقط ویژگی هایی که برای متغیرهای این محصول استفاده نمی شوند در این لیست وجود دارند.')
                    ->schema([
                        Select::make('feature')
                            ->label('ویژگی')
                            ->options(function (Get $get) use ($static_features) {
                                $exceptions = array_unique(array_values(Arr::pluck($get('../..'), 'feature')));
                                $exceptions = array_diff($exceptions, [$get('feature')]);
                                // $exceptions = array_merge($exceptions, $static_features);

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
    }

    protected static function sideBarSchema(Schema $schema): \Filament\Schemas\Components\Grid
    {
        $isVariant = $schema->getRecord()->type === ProductType::VARIANT;
        $hideWhenVariant = function (Model $record) {
            return $record->type === ProductType::VARIANT;
        };
        return Grid::make(1)->schema([
            Section::make('تصویر شاخص')->schema([
                $isVariant
                ? PhotoPicker::make('cover_image')
                    ->collection('cover-image')
                    ->hiddenLabel(true)
                :  PhotoPicker::make('cover_images')
                    ->collection('cover-images')
                    ->hiddenLabel(true)
                    ->aboveContent($isVariant ? '' : 'می توانید تا دو تصویر انتخاب کنید')
                    ->multiple()
                
            ]),
            Section::make('وضعیت')->hidden($hideWhenVariant)
                ->schema([
                    Toggle::make('is_active')->label('انتشار محصول')->belowLabel('وقتی فعال باشد محصول در وبسایت نمایش داده می شود.'),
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
                        ->createOptionModalHeading('ایجاد دسته بندی جدید')
                        ->saveRelationshipsUsing(function (Product $record, $state) {
                            DB::transaction(function() use ($record, $state) {
                                if ($record->variants()->count()) {
                                    $children = $record->variants()->get();
                                    foreach ($children as $child) {
                                        $child->categories()->sync($state);
                                    }    
                                }
                                $record->categories()->sync($state);
                            });
                        }),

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
