<?php

namespace App\Filament\Resources\Discounts;

use App\Filament\Resources\Discounts\Pages\CreateDiscount;
use App\Filament\Resources\Discounts\Pages\EditDiscount;
use App\Filament\Resources\Discounts\Pages\ListDiscounts;
use App\Filament\Resources\Discounts\Pages\ViewDiscount;
use App\Filament\Resources\Discounts\Schemas\DiscountForm;
use App\Filament\Resources\Discounts\Tables\DiscountsTable;
use App\Models\Discount;
use App\Traits\TranslatableFilamentModelLabels;
use BackedEnum;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;
use Override;

class DiscountResource extends Resource
{
    use TranslatableFilamentModelLabels;

    protected static ?string $model = Discount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::PercentBadge;

    protected static ?string $recordTitleAttribute = 'name';
    
    protected static string|UnitEnum|null $navigationGroup = 'امور مالی';

    public static function form(Schema $schema): Schema
    {
        return DiscountForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DiscountsTable::configure($table);
    }

    #[Override]
    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema(Section::make()->columnSpanFull()->columns(2)->schema([
                TextEntry::make('code')
                    ->label('کد تخفیف'),

                TextEntry::make('discount_value')
                    ->label('مقدار تخفیف'),

                TextEntry::make('max_discount_amount')
                    ->label('حداکثر مبلغ تخفیف'),

                TextEntry::make('created_at')
                    ->label('تاریخ ایجاد')
                    ->dateTime(),
            ]));
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDiscounts::route('/'),
            'create' => CreateDiscount::route('/create'),
            'view' => ViewDiscount::route('/{record}'),
            'edit' => EditDiscount::route('/{record}/edit'),
        ];
    }
}
