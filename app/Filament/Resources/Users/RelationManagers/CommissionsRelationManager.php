<?php

namespace App\Filament\Resources\Users\RelationManagers;

use App\Enums\UserRoleType;
use App\Filament\Resources\AffiliateCommissions\AffiliateCommissionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Override;

class CommissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'commissions';

    protected static ?string $relatedResource = AffiliateCommissionResource::class;

    #[Override]
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->role_type == UserRoleType::AFFILIATE;
    }

    public function table(Table $table): Table
    {
        return $table
            ->headerActions([
                CreateAction::make(),
            ]);
    }
}
