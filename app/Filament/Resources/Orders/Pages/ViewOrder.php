<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;
use Override;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('Invoice')->translateLabel()
                    ->url(fn(Order $record) => route('label.single', ['order' => $record->getKey()]))
                    ->button()
                    ->openUrlInNewTab()
                    ->hidden(fn(Order $record) => !in_array($record->status, [OrderStatus::SHIPPED, OrderStatus::PACKAGED, OrderStatus::PROCESSING])),
        ];
    }

    #[Override]
    public function getRecordTitle(): string|Htmlable
    {
        return 'سفارش ' . $this->record->tracking_code;
    }

    // #[Override]
    // public function getTitle(): string|Htmlable
    // {
    //     return 'مشاهده سفارش ' . $this->getRecordTitle();
    // }
}
