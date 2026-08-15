<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Enums\ProductType;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Feature;
use App\Models\FeatureVariable;
use App\Models\Product;
use App\Models\ProductFeature;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateProductWizardForm
{
    public static function configure(Schema $schema): Schema
    {
        $parentId = $schema->getRecord()?->parent_id ?: request()->query('parent_id');
        $parentProduct = $parentId ? Product::find($parentId) : null;

        return $schema
            ->components(
                Wizard::make([
                    // Step 1
                    Step::make('نوع محصول')
                        ->schema([
                            Select::make('type')
                                ->label('نوع محصول')
                                ->options(ProductType::class)
                                ->default($parentProduct?->id ? 'V' : 'S')
                                ->required()
                                ->disabled(fn() => $parentProduct?->id)
                                ->afterStateUpdated(function(Set $set) {
                                    $set('features', []);
                                })
                                ->reactive(),
                            Select::make('parent_id')
                                ->relationship('parent', 'title')
                                ->disabled(fn() => $parentProduct?->id)
                                ->default($parentProduct?->id)
                                ->label('محصول والد')
                                ->hiddenJs(function (Get $get) {
                                    return $get('type') !== ProductType::VARIANT;
                                })
                                ->preload()
                                ->optionsLimit(3)
                                ->searchable()
                                ->required(function (Get $get) {
                                    return $get('type') === ProductType::VARIANT;
                                })
                                ->reactive(),
                            
                            Section::make()
                                ->columnSpanFull()
                                ->schema(function (Model|null $record, Get $get) use ($parentProduct) {
                                    if (! $parentProduct) {
                                        $parentProduct = Product::find($get('parent_id'));
                                    }

                                    $recordType = $get('type');

                                    switch ($recordType) {
                                        case ProductType::VARIABLE:
                                        case ProductType::SIMPLE:
                                            return [
                                                Repeater::make('features')
                                                ->defaultItems(0)
                                                ->columnSpanFull()
                                                ->columns(3)
                                                ->label('ویژگی ها')
                                                ->belowLabel('در افزودن ویژگی ها دقت کنید زیرا در مرحله پس از ثبت فقط می توانید متغیرهای ویژگی های انتخاب شده را تغییر دهید.')
                                                ->schema([
                                                    Toggle::make('use_for_variants')
                                                        ->label('استفاده برای محصولات متغیر')
                                                        ->belowContent('وقتی روشن باشد محصولات متغیر زیرمجموعه این محصول بر مبنای این ویژگی تعریف می شوند.')
                                                        ->columnSpanFull()
                                                        ->afterStateUpdated(function (callable $set) {
                                                            $set('variables', null);
                                                            $set('variable', null);
                                                        })
                                                        ->hidden($recordType === ProductType::SIMPLE),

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
                                            // $variable_keys = 
                                            // dd();
                                            // $parentProduct->load('attribute_options', 'variants.attribute_options');
                                            // // dd($parentProduct->variants->map(fn($p) => $p->attribute_options->pluck('id')->toArray())->toArray());
                                            // $attrs = \App\Models\Attribute::whereIn('id', $parentProduct->attribute_options->pluck('attribute_id'))->get();

                                            // return $attrs->map(function ($attr, int $index) use ($parentProduct, $selected) {
                                            //     $options = $parentProduct->attribute_options->where('attribute_id', $attr->id)->pluck('label', 'id');
                                            //     return Radio::make("attribute_options.{$attr->id}")->label($attr->label)->options($options)->formatStateUsing(
                                            //         fn() => $selected ? (
                                            //             array_values(array_intersect($selected, $options->keys()->toArray()))[0] ?? ''
                                            //         ) : ''
                                            //     )->required();
                                            // })->toArray();
                                            // $count = $parentProduct->attribute_options->groupBy('attribute_id')->map(fn($item) => $item->count())->reduce(function (?int $carry, int $item) {
                                            //     return $carry + $item;
                                            // });

                                            // $items = Arr::crossJoin(...$parentProduct->attribute_options->groupBy('attribute_id')->toArray());

                                            // dd(array_map(fn(array $opts) => array_map(fn(array $opt) => $opt['label'], $opts), $items));
                                            // return Radio::make('options')->label('ویژگی')->options(
                                            //     array_map(fn(array $opts) => array_map(fn(array $opt) => $opt['label'], $opts), $items)
                                            // )->required();
                                    }
                                }),
                        ])->columns(2),
                    // Step 2
                    Step::make('مشخصات کلی')
                        ->schema([
                            TextInput::make('title')
                                ->translateLabel()
                                ->required(fn(Get $get) => $get('type') !== ProductType::VARIANT),
                        ])
                        ->columns(2),
                    // Step 2.5
                    Step::make('دسته بندی')
                        ->hidden(function (Get $get) {
                            return $get('type') === ProductType::VARIANT;
                        })
                        ->columns(2)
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
                        ->hidden(function (Get $get) {
                            return $get('type') === ProductType::VARIABLE;
                        })
                        ->schema([
                            Section::make('قیمت گذاری')
                                ->schema([
                                    TextInput::make('price')
                                        ->translateLabel()
                                        ->numeric()
                                        ->mask(RawJs::make('$money($input)'))
                                        ->stripCharacters(',')
                                        ->suffix('تومان')
                                        ->required(function (Get $get) {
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
                                    TextInput::make('sku')
                                        ->label('SKU')
                                        ->translateLabel()
                                        ->unique(),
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
