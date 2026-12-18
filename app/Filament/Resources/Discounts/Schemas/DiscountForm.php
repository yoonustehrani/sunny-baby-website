<?php

namespace App\Filament\Resources\Discounts\Schemas;

use App\DiscountManager;
use App\Enums\ComparingOperatorType;
use App\Enums\DiscountBasis;
use App\Enums\DiscountMethod;
use App\Enums\DiscountRuleType;
use App\Enums\DiscountTargetType;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\{Get, Set};
use Filament\Schemas\Schema;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Illuminate\Database\Eloquent\Builder;

class DiscountForm
{
    public static function configure(Schema $schema): Schema
    {
        $discountManager = new DiscountManager();
        return $schema
            ->components([
                Tabs::make()
                    ->persistTabInQueryString()
                    ->columnSpanFull()
                    ->schema([
                        Tab::make('اطلاعات کلی')
                            ->icon(Heroicon::InformationCircle)
                            ->key('general')
                            ->columns(3)
                            ->schema([
                                TextInput::make('name')
                                    ->translateLabel()
                                    ->required(),
                                Radio::make('target')
                                    ->label('آیتم تخفیف')
                                    ->options(DiscountTargetType::class)
                                    ->required()
                                    // ->columnSpan(2)
                                    ->columns(2),
                                Toggle::make('auto_apply')
                                    ->extraFieldWrapperAttributes([
                                        'class' => 'py-4'
                                    ])
                                    ->label('اعمال خودکار تخفیف')
                                    ->belowLabel('بدون نیاز به ثبت کد تخفیف')
                                    // ->hintIcon(Heroicon::PercentBadge)
                                    ->afterStateUpdated(function($state, Set $set) {
                                        if ($state) {
                                            $set('code', null);
                                        }
                                    })
                                    ->reactive(),
                                TextInput::make('code')
                                    ->label('کد تخفیف')
                                    ->default(null)
                                    ->disabled(fn(Get $get) => !!$get('auto_apply'))
                                    ->required(fn(Get $get) => !!!$get('auto_apply')),
                            ]),
                        Tab::make('مقدار تخفیف')
                            ->icon(Heroicon::CurrencyDollar)
                            ->key('amount')
                            ->columns(6)
                            ->schema([
                                Radio::make('basis')
                                    ->label('مبنای محاسبه')
                                    ->options(DiscountBasis::class)
                                    ->default(DiscountBasis::CART)
                                    ->required()
                                    ->columnSpan(2)
                                    ->columns(2),
                                Radio::make('method')
                                    ->label('روش تخفیف')
                                    ->options(DiscountMethod::class)
                                    ->required()
                                    ->columnSpan(2)
                                    ->columns(2)
                                    ->reactive(),
                                TextInput::make('value')
                                    ->label('مقدار تخفیف')
                                    ->required()
                                    ->hidden(fn(Get $get) => is_null($get('method')))
                                    ->numeric()
                                    ->mask(fn(Get $get) => $get('method') === DiscountMethod::PERCENTAGE ? null : RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->suffix(fn(Get $get) => $get('method') === DiscountMethod::PERCENTAGE ? '%' : 'تومان')
                                    ->maxValue(fn(Get $get) => $get('method') === DiscountMethod::PERCENTAGE ? 100 : null)
                                    ->extraAlpineAttributes(fn(Get $get) => $get('method') === DiscountMethod::PERCENTAGE ? ['x-on:input' => '$el.value = Math.min(100, $el.value)'] : []),
                            ]),
                        Tab::make('محدودیت ها')
                            ->icon(Heroicon::HandRaised)
                            ->key('limits')
                            ->columns(3)
                            ->schema([
                                TextInput::make('max_discount_amount')
                                    ->label('حداکثر مبلغ تخفیف')
                                    ->numeric()
                                    ->mask(RawJs::make('$money($input)'))
                                    ->stripCharacters(',')
                                    ->suffix('تومان')
                                    ->visible(fn(Get $get) => $get('method') === DiscountMethod::PERCENTAGE),
                                DateTimePicker::make('activates_at')
                                    ->label('تاریخ فعالسازی')
                                    ->required()
                                    ->jalali()
                                    ->default(now()),
                                DateTimePicker::make('expires_at')
                                    ->label('تاریخ انقضا')
                                    ->jalali(),
                                Grid::make(2)->columnSpan(2)->schema([
                                    TextInput::make('max_usage')
                                        ->label('محدودیت استفاده')
                                        ->numeric()
                                        ->default(null),
                                    TextInput::make('max_user_usage')
                                        ->label('محدودیت استفاده هر کاربر')
                                        ->numeric()
                                        ->default(null)
                                ]),
                            ]),
                        Tab::make('شرایط')
                            ->icon(Heroicon::NumberedList)
                            ->key('conditions')
                            ->schema([
                                Section::make('شرایط عمومی')->schema([
                                    Toggle::make('exclude_discounted_items')
                                        ->label('فقط برای محصولاتی که تخفیف ندارند')
                                        ->afterLabel('این کد تخفیف برای محصولاتی که تخفیف دارند محاسبه نمی‌شود.'),
                                    Toggle::make('available_to_affiliate')
                                        ->label('برای همکاران هم قابل استفاده است.')
                                        ->afterLabel('همکاران در فروش هم می‌توانند از این کد تخفیف استفاده کنند.'),
                                    Toggle::make('is_exclusive')
                                        ->label('انحصاری')
                                        ->afterLabel('اگر این گزینه فعال باشد با کد تخفیف های دیگر نمی‌تواند ترکیب شود.'),
                                ])->columns(2),
                                Repeater::make('rules')
                                    ->label('شرایط')
                                    ->relationship('rules')
                                    ->hiddenLabel()
                                    ->columns(3)
                                    ->defaultItems(0)
                                    ->schema([
                                        Select::make('type')
                                            ->label('شرط')
                                            ->required()
                                            ->options(DiscountRuleType::class)
                                            ->reactive()
                                            ->afterStateUpdated(function(Set $set) {
                                                $set('operator', null);
                                                $set('value', null);
                                            }),
                                        Select::make('operator')
                                            ->label('عملیات')
                                            ->options(function(Get $get) use ($discountManager) {
                                                if($get('type')) {
                                                    return collect($discountManager->getOperators($get('type')))->mapWithKeys(fn(ComparingOperatorType $x) => [$x->value => $x->getLabel()]);
                                                }
                                                return [];
                                            })
                                            ->required()
                                            ->reactive()
                                            ->afterStateUpdated(fn(Set $set) => $set('value', null))
                                            ->disabled(fn(Get $get) => is_null($get('type'))),

                                        self::getValueField()
                                        // Select::make('value')
                                        //     ->label('مقدار')
                                        //     ->searchable(function(Get $get) use ($discountManager) {
                                        //         $type = $get('type');
                                        //         if ($type) {
                                        //             $valueProvider = $discountManager->getValueOptions($type);
                                        //             if ($valueProvider instanceof Builder) {
                                        //                 return true;
                                        //             }
                                        //         }
                                        //         return false;
                                        //     })
                                        //     ->options(function(Get $get) use ($discountManager) {
                                        //         $type = $get('type');
                                        //         if ($type) {
                                        //             $valueProvider = $discountManager->getValueOptions($type);
                                        //             if (is_array($valueProvider)) {
                                        //                 return $valueProvider;
                                        //             }
                                        //         }
                                        //         return [];
                                        //     })
                                        //     ->disabled(fn(Get $get) => is_null($get('type'))),
                                    ])
                            ])
                ])
            ]);
    }
    protected static function getValueField()
    {
        return Grid::make(1)->schema(function (Get $get) {
            $discountManager = new DiscountManager();
            $type = $get('type');
            $operator = $get('operator');
            if (!$type || !$operator) {
                return [];
            }
            $valueProvider = $discountManager->getValueOptions($type);

            switch (true) {
                case is_null($valueProvider):
                    return [
                        TextInput::make('value')
                            ->label('مقدار')
                            ->numeric()
                            ->required()
                            ->minValue(0)
                    ];
                case is_string($valueProvider):
                    if ($valueProvider === 'price') {
                        return [
                            TextInput::make('value')
                                ->label('مقدار')
                                ->numeric()
                                ->required()
                                ->minValue(0)
                                ->mask(RawJs::make('$money($input)'))
                                ->stripCharacters(',')
                                ->suffix('تومان')
                        ];
                    } else if (enum_exists($valueProvider)) {
                        $multiple = !!in_array($operator, [ComparingOperatorType::IN->value, ComparingOperatorType::NOT_IN->value]);

                        return [
                            Select::make('value')
                                ->label('مقدار')
                                ->options($valueProvider)
                                ->multiple($multiple)
                                ->key($get('id').$type->value.$operator)
                                ->required(),
                        ];
                    }
                    break;
                case is_array($valueProvider):
                    if (count($valueProvider) && $valueProvider[0] instanceof Builder) {
                        [$query, $columns] = $valueProvider;
                        $multiple = !!in_array($operator, [ComparingOperatorType::IN->value, ComparingOperatorType::NOT_IN->value]);
                        $baseSelect = Select::make('value')
                                ->label('مقدار')
                                ->searchable()
                                ->getSearchResultsUsing(function (string $search) use ($columns, $query) {
                                    if (! $search) {
                                        return [];
                                    }

                                    $term = "%{$search}%";

                                    $query = clone $query;

                                    $query->where(function (Builder $query) use ($columns, $term) {
                                        foreach ($columns as $column) {
                                            $query->orWhere($column, 'like', $term);
                                        }
                                    });

                                    return $query->pluck($columns[0], 'id')->toArray();
                                })
                                ->multiple($multiple)
                                ->required()
                                ->key($get('id').$type->value.$operator);
                        return [
                            $multiple
                                ? $baseSelect->getOptionLabelsUsing(function (array $values) use ($query, $columns) {
                                    return (clone $query)
                                        ->whereIn('id', $values)
                                        ->pluck($columns[0], 'id')
                                        ->toArray();
                                })
                                : $baseSelect->getOptionLabelUsing(function ($value) use ($query, $columns) {
                                    return (clone $query)
                                        ->find($value)
                                        ->{$columns[0]};
                                })
                                
                        ];
                    }
                    return [
                        Select::make('value')
                            ->label('مقدار')
                            ->options($valueProvider)
                            ->required()
                    ];
            }

            return [];
        });
    }
}
