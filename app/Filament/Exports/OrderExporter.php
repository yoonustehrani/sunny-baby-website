<?php

namespace App\Filament\Exports;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Support\Number;

class OrderExporter extends Exporter
{
    protected static ?string $model = Order::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('tracking_code')
                ->label('شناسه پیگیری'),

            ExportColumn::make('user.phone_number')
                ->label(__('Customer')),

            ExportColumn::make('status')
                ->label(__('Status'))
                ->formatStateUsing(fn ($state): string => match (true) {
                    $state instanceof OrderStatus => $state->getLabel(),
                    filled($state) => OrderStatus::tryFrom((string) $state)?->getLabel() ?? (string) $state,
                    default => '',
                }),

            ExportColumn::make('type')
                ->label('توسط')
                ->formatStateUsing(fn ($state): string => match (true) {
                    $state instanceof OrderType => $state->getLabel(),
                    filled($state) => OrderType::tryFrom((string) $state)?->getLabel() ?? (string) $state,
                    default => '',
                }),

            ExportColumn::make('total')
                ->label(__('Total'))
                ->formatStateUsing(fn ($state) => filled($state) ? Number::format($state) : ''),

            ExportColumn::make('total_paid')
                ->label('مجموع پرداختی')
                ->formatStateUsing(fn ($state) => filled($state) ? Number::format($state) : ''),

            ExportColumn::make('surplus')
                ->label('باقی مانده')
                ->state(function (Order $record): float {
                    return Number::format($record->total - $record->total_paid);
                }),

            ExportColumn::make('created_at')
                ->label(__('Created at'))
                ->formatStateUsing(fn ($state) => $state ? jdate($state)->format('Y/m/d H:i') : ''),

            ExportColumn::make('updated_at')
                ->label(__('Updated at'))
                ->formatStateUsing(fn ($state) => $state ? jdate($state)->format('Y/m/d H:i') : ''),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'خروجی سفارش‌ها انجام شد و' . Number::format($export->successful_rows) . ' ردیف' . ' خروجی گرفته شد.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' ' . Number::format($failedRowsCount) . ' ' . str('row')->plural($failedRowsCount) . ' failed to export.';
        }

        return $body;
    }
}