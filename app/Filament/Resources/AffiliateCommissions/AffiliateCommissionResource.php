<?php

namespace App\Filament\Resources\AffiliateCommissions;

use App\Filament\Resources\AffiliateCommissions\Pages\CreateAffiliateCommission;
use App\Filament\Resources\AffiliateCommissions\Pages\EditAffiliateCommission;
use App\Filament\Resources\AffiliateCommissions\Pages\ListAffiliateCommissions;
use App\Filament\Resources\AffiliateCommissions\Schemas\AffiliateCommissionForm;
use App\Filament\Resources\AffiliateCommissions\Tables\AffiliateCommissionsTable;
use App\Models\AffiliateCommission;
use App\Traits\TranslatableFilamentModelLabels;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;
use UnitEnum;

class AffiliateCommissionResource extends Resource
{
    use TranslatableFilamentModelLabels;

    protected static ?string $model = AffiliateCommission::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::CurrencyDollar;

    protected static ?string $recordTitleAttribute = 'start_date';
    
    protected static string|UnitEnum|null $navigationGroup = 'امور مالی';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return AffiliateCommissionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AffiliateCommissionsTable::configure($table);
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
            'index' => ListAffiliateCommissions::route('/'),
            'create' => CreateAffiliateCommission::route('/create'),
            'edit' => EditAffiliateCommission::route('/{record}/edit'),
        ];
    }
}
