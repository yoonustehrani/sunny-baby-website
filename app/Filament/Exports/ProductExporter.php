<?php

namespace App\Filament\Exports;

use App\Enums\ProductType;
use App\Models\Product;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class ProductExporter extends Exporter
{
    protected static ?string $model = Product::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')
                ->label('شناسه'),
            ExportColumn::make('sku')
                ->label('کد'),
            ExportColumn::make('type')
                ->label('نوع محصول'),
            ExportColumn::make('title')
                ->label('عنوان'),
            ExportColumn::make('price')
                ->label(__('Price')),
            ExportColumn::make('discounted_price')
                ->label(__('Discounted price')),
            ExportColumn::make('affiliate_price')
                ->label(__('Affiliate price')),
            ExportColumn::make('parent_id')->label('شناسه والد'),
            ExportColumn::make('brand.name')->label('برند')
                ->formatStateUsing(fn($state) => ProductType::tryFrom($state)?->getLabel() ?: ''),
            ExportColumn::make('stock')->label(__('Stock')),
            ExportColumn::make('categories')
                    ->getStateUsing(function($record) {
                        return implode(
                            '<br>',
                            flattenCategoryTree(
                                buildCategoryTree($record->categories->toArray())
                            )
                        );
                    })->label('دسته بندی‌ها'),
            // ExportColumn::make('weight')->label(__('Weight')),
            // ExportColumn::make('is_active')->label(__('نمایش؟'))
                // ->formatStateUsing(fn ($state) => check_or_cross($state)),
            ExportColumn::make('deleted_at')->label(__('Deleted at'))
                ->formatStateUsing(fn ($state) => $state ? jdate($state)->format('Y/m/d H:i') : ''),
            ExportColumn::make('created_at')->label(__('Created at'))
                ->formatStateUsing(fn ($state) => $state ? jdate($state)->format('Y/m/d H:i') : ''),
            ExportColumn::make('updated_at')->label(__('Updated at'))
                ->formatStateUsing(fn ($state) => $state ? jdate($state)->format('Y/m/d H:i') : ''),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'فرآیند خروجی به پایان رسید و ' . Number::format($export->successful_rows) . ' ردیف ' . ' خروجی گرفته شد.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . Number::format($failedRowsCount) . ' ردیف ' . ' خروجی انجام نشد.';
        }

        return $body;
    }
}
