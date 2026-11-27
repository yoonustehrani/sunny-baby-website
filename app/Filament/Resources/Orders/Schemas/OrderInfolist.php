<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Facades\Shipping;
use App\Models\City;
use App\Models\Order;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\{TextEntry};
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        // $rec = $schema->getRecord();
        // $rec->load('shipment');
        // dd($rec->toArray());
        return $schema
            ->components([
                Grid::make([
                    'default' => 1,
                    'lg' => 6
                ])->schema([
                    self::mainColumn($schema)->columnSpan(4),
                    self::sideBarSchema($schema)->columnSpan(2)
                ])->columnSpanFull(),
            ]);
    }

    protected static function sideBarSchema(Schema $schema)
    {
        return Grid::make(1)->schema([
            Section::make('صورتحساب')
                ->icon(Heroicon::ReceiptPercent)
                ->columnSpanFull()
                ->columns(1)
                ->schema([
                    TextEntry::make('subtotal')
                        ->translateLabel()
                        ->numeric()
                        ->afterContent('تومان'),
                    TextEntry::make('total_discount')
                        ->label('Total Discount')
                        ->translateLabel()
                        ->numeric()
                        ->afterContent('تومان'),
                    TextEntry::make('shipping_total')
                        ->label('هزینه ارسال')
                        ->numeric()
                        ->afterContent('تومان'),
                    TextEntry::make('total')
                        ->label('جمع کل')
                        ->numeric()
                        ->afterContent('تومان'),
                    TextEntry::make('total_paid')
                        ->label('Total Paid')
                        ->translateLabel()
                        ->numeric()
                        ->afterContent('تومان'),
                    TextEntry::make('to_be_paid')
                        ->label('باقی مانده')
                        ->state(fn(Order $record) => $record->total - $record->total_paid)
                        ->numeric()
                        ->afterContent('تومان'),
                ]),
            Section::make('یادداشت سفارش')
                ->columnSpanFull()
                ->columns(1)
                ->schema([
                    TextEntry::make('notes')
                        ->hiddenLabel(true)
                ])
                ->visible(fn(Model $record) => !is_null($record->notes))
        ]);
    }

    protected static function mainColumn(Schema $schema)
    {
        $record = $schema->getRecord();
        $record->load('shipment.address.city');

        return  Grid::make(1)->schema([
            Section::make('سفارش')
                ->icon(Heroicon::Document)
                ->translateLabel()
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextEntry::make('user.phone_number')
                        ->label('Customer')
                        ->translateLabel()
                        ->url(fn ($record) => route(
                            'filament.admin.resources.users.view',
                            $record->user_id
                        ))
                        ->color('info'),
                    TextEntry::make('type')
                        ->label('ثبت توسط')
                        ->badge(),
                        // ->numeric(),
                    TextEntry::make('status')
                        ->translateLabel()
                        ->badge(),
                    TextEntry::make('mutable_until')
                        ->label('انقضای سبدخرید')
                        ->placeholder('-')
                        ->jalaliDateTime(),
                    TextEntry::make('created_at')
                        ->translateLabel()
                        ->jalaliDateTime()
                        ->placeholder('-'),
                    TextEntry::make('updated_at')
                        ->translateLabel()
                        ->jalaliDateTime()
                        ->placeholder('-'),
                    TextEntry::make('deleted_at')
                        ->translateLabel()
                        ->jalaliDateTime()
                        ->visible(fn (Order $record): bool => $record->trashed()),
                ]),
            Section::make('حمل و نقل')
                ->icon(Heroicon::Truck)
                ->translateLabel()
                ->columnSpanFull()
                ->columns(3)
                ->schema([
                    TextEntry::make('shipment.carrier_class')
                        ->formatStateUsing(fn($state) => $state ? Shipping::carrier($state)->getName() : null)
                        ->label('روش حمل و نقل')
                        ->placeholder('-'),
                    TextEntry::make('shipment.tracking_number')
                        ->label('کد پیگیری')
                        ->placeholder('-'),
                    TextEntry::make('shipment.shipped_at')
                        ->label('تاریخ ارسال')
                        ->placeholder('-')
                        ->jalaliDate(),
                    TextEntry::make('shipment.cost')
                        ->label('هزینه ارسال')
                        ->placeholder('-')
                        ->suffix(' تومان'),
                    TextEntry::make('shipment.discount')
                        ->label('تخفیف')
                        ->placeholder('-')
                        ->suffix(' تومان'),
                    TextEntry::make('shipment.pay_type')
                        ->label('شرایط پرداخت')
                        ->placeholder('-')
                        ->badge(),
                ])
                ->hidden(fn(Model $record) => is_null($record->shipment) || is_null($record->shipment->carrier_class)),
            Section::make('آدرس')
                ->columns(2)
                ->icon(Heroicon::MapPin)
                ->schema([
                    TextEntry::make('shipment.address.fullname')
                        ->label('نام و نام خانوادگی'),
                    TextEntry::make('shipment.address.phone_number')
                        ->translateLabel(),
                    TextEntry::make('shipment.address.zip')
                        ->label('کد پستی'),
                        // ->label('کد پستی'),
                    TextEntry::make('shipment.address.city')
                        ->label('شهر')
                        ->formatStateUsing(function(City $state) {
                            return $state->province->name . ' > ' . $state->name;
                        }),
                    TextEntry::make('shipment.address.text')
                        ->label('آدرس')
                        ->columnSpanFull()
                ])
                ->hidden(fn() => is_null($record->shipment?->address_id)),
        ]);
    }
}
