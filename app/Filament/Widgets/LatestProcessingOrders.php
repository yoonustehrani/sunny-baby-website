<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestProcessingOrders extends TableWidget
{
    use HasWidgetShield;

    protected static function getWidgetPermission(): ?string
    {
        return 'ViewAny:Order';
    }

    protected static ?int $sort = 1;
    protected static ?string $heading = 'آخرین سفارشات ثبت شده';

    // protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $getRecordUrl = fn(Order $record) => OrderResource::getUrl('view', ['record' => $record->getKey()]);
        return OrderResource::table($table)
            ->columns([
                TextColumn::make('tracking_code')
                    ->label('شناسه پیگیری')
                    ->searchable(),
                TextColumn::make('user.phone_number')
                    ->searchable()
                    ->label('Customer')
                    ->translateLabel(),
                TextColumn::make('total_paid')
                    ->numeric()
                    ->label('پرداختی'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->since()
                    ->sortable()
                    ->translateLabel(),
            ])
            ->query(fn (): Builder => Order::query()->latest()->whereStatus(OrderStatus::PROCESSING))
            ->filters([])
            ->recordUrl($getRecordUrl)
            ->recordActions([
                ViewAction::make()
                    ->iconButton()
                    ->url($getRecordUrl)
            ]);
    }
}   
