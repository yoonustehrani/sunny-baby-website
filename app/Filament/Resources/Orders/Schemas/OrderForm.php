<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Facades\Shipping;
use App\Services\Shipping\Carrier;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('status')
                    ->options(function (?Model $record) {
                        $currentStatus = $record?->status;
                        $statusOptions = match ($currentStatus) {
                            OrderStatus::PENDING => [ OrderStatus::PROCESSING, OrderStatus::CANCELLED],
                            OrderStatus::SUSPENDED => [OrderStatus::PROCESSING],
                            OrderStatus::PROCESSING => [
                                OrderStatus::PACKAGED,
                                OrderStatus::SHIPPED,
                                OrderStatus::RETURNED,
                                // OrderStatus::SUSPENDED
                            ],
                            OrderStatus::PACKAGED => [OrderStatus::SHIPPED],
                            OrderStatus::CANCELLED => [],
                            default => null
                        };
                        return is_null($statusOptions)
                            ? OrderStatus::class
                            : collect($statusOptions)->merge([$currentStatus])->mapWithKeys(fn(OrderStatus $x) => [$x->value => $x->getLabel()]);
                    })
                    ->required()
                    ->translateLabel(),
                DateTimePicker::make('mutable_until')
                    ->label('انقضای سبدخرید')
                    ->jalali()
                    ->suffixAction(
                        Action::make('nullify')
                            ->icon(Heroicon::Trash)
                            ->action(fn(Set $set) => $set('mutable_until', null))
                    ),
                Fieldset::make('shipment')
                    ->label('حمل و نقل')
                    ->relationship('shipment')
                    ->columns(1)
                    ->schema([
                        Select::make('carrier_class')
                            ->label('روش ارسال')
                            ->options(
                                collect(Shipping::carriers())->mapWithKeys(fn($carrier) => [
                                    $carrier => Shipping::carrier($carrier)->getName()
                                ])->toArray()
                            )
                    ])
            ]);
    }
}
