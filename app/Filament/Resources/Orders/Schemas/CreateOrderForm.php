<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\ProductType;
use App\Enums\UserRoleType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\OrderService;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

if (! function_exists('product_select_option_html')) {
    function product_select_option_html(Product $product)
    {
        $img = '';
        $relation = $product->type === ProductType::VARIANT ? $product->cover_image : ($product->cover_images[0] ?? null);

        if ($relation) {
            $img = <<<HTML
                <img class="h-15 w-auto rounded-md shadow-md" src="{$relation->file->thumbnail_url}">
            HTML;
        }

        $sku = $product->sku ? 'کد ' . $product->sku : '';

        return <<<HTML
            <div class="flex items-center gap-2">
                {$img}
                <p class="text-base">{$product->title}</p>
                <span>{$sku}</span>
            </div>
        HTML;
    }
}

class CreateOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('خریدار')
                    ->required()
                    ->relationship(
                        name: 'user',
                        titleAttribute: 'phone_number',
                        modifyQueryUsing: fn(Builder $query) => $query
                            ->where('role_type', '<>', UserRoleType::ADMIN),
                    )
                    ->getOptionLabelFromRecordUsing(function (Model $record): string {
                        $label = $record->phone_number;

                        if ($record->name) {
                            $label .= " ({$record->name})";
                        }

                        return $label;
                    })
                    ->searchable(['name', 'phone_number'])
                    ->preload()
                    ->createOptionForm([
                        Grid::make()
                            ->columns(2)
                            ->schema([
                                Hidden::make('role_type')
                                    ->default(UserRoleType::CUSTOMER->value),
                                TextInput::make('name')
                                    ->translateLabel(),

                                TextInput::make('phone_number')
                                    ->translateLabel()
                                    ->unique()
                                    ->required(),
                            ]),
                    ])
                    ->createOptionModalHeading('مشتری جدید'),
                static::orderItemsSection()->columnSpanFull()
            ]);
    }

    protected static function orderItemsSection()
    {
        return Section::make([
            Repeater::make('items')
                ->label('آیتم های سفارش')
                ->columnSpanFull()
                ->columns(2)
                ->relationship('items')
                ->required()
                ->schema([
                    Hidden::make('product_id')->required(),
                    Hidden::make('parent_product_id'),

                    Select::make('product')
                        ->required()
                        ->translateLabel()
                        ->searchable()
                        ->getSearchResultsUsing(function (?string $search): array {
                            $query = Product::query()
                                ->forShopList()
                                ->with('cover_images.file');

                            if (filled($search)) {
                                $query->where('title', 'like', "%{$search}%")
                                    ->orWhere('sku', 'like', "{$search}%");
                            }

                            return $query
                                ->limit(5)
                                ->get()
                                ->mapWithKeys(function (Product $product): array {
                                    return [
                                        $product->id => product_select_option_html($product),
                                    ];
                                })
                                ->all();
                        })
                        ->allowHtml()
                        ->getOptionLabelUsing(
                            fn (string $value): ?string => Product::find($value)?->id
                        )
                        ->afterStateUpdated(function (callable $set, callable $get) {
                            $set('variation', false);
                            $set('quantity', false);
                            $p = $get('product');
                            if (is_null($p)) {
                                $set('parent_product_id', null);
                                $set('product_id', null);
                                return;
                            }

                            $p = Product::find($p);
                            if ($p->type == ProductType::VARIABLE) {
                                $set('product_id', null);
                                $set('parent_product_id', $p->id);
                            } else {
                                $set('product_id', $p->id);
                                $set('parent_product_id', null);
                            }
                        }),

                    Select::make('variation')
                        ->label('متغیر')
                        ->hidden(fn(callable $get) => is_null($get('parent_product_id')))
                        ->required(fn(callable $get) => !is_null($get('parent_product_id')))
                        ->translateLabel()
                        ->options(function (callable $get): array {
                            return Product::query()
                                ->with('cover_image.file')
                                ->whereParentId($get('parent_product_id'))
                                ->get()
                                ->mapWithKeys(function (Product $product): array {
                                    return [
                                        $product->id => product_select_option_html($product),
                                    ];
                                })
                                ->all();
                        })
                        ->allowHtml()
                        ->getOptionLabelUsing(
                            fn (string $value): ?string => Product::find($value)?->id
                        )
                        ->afterStateUpdated(function (callable $set, callable $get) {
                            $set('quantity', false);
                            $set('product_id', $get('variation'));
                        }),

                    TextInput::make('quantity')
                        ->translateLabel()
                        ->disabled(fn(callable $get) => is_null($get('product_id')))
                        ->integer()
                        ->minValue(1)
                        ->maxValue(function (callable $get, Field $component) {
                            if ($get('product_id')) {
                                $p = Product::find($get('product_id'));
                                $component->belowContent($p->available_stock . ' عدد در انبار موجود است.');
                                return $p->available_stock;
                            }
                            return null;
                        })
                        ->required()
                ])
                ->reactive()
                ->saveRelationshipsUsing(static function(Order $record, array $state) {
                    $orderService = OrderService::fromRawItems(
                        rawOrderItems: collect($state)->pluck('quantity', 'product_id')->toArray(),
                        order: $record
                    );
                    $orderService->save();
                })
        ]);
    }
}
