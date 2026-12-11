<?php

namespace App\Filament\Resources\AffiliateCommissions\Pages;

use App\Filament\Resources\AffiliateCommissions\AffiliateCommissionResource;
use App\Filament\Resources\AffiliateCommissions\Schemas\NewCommissionForm;
use App\Filament\Resources\AffiliateCommissions\Widgets\UsersAffiliateOrdersTable;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Override;

class CreateAffiliateCommission extends CreateRecord
{
    protected static string $resource = AffiliateCommissionResource::class;

    #[Override]
    public function form(Schema $schema): Schema
    {
        return NewCommissionForm::configure($schema);
    }

    #[Override]
    public function getWidgetData(): array
    {
        return $this->data;
    }

    #[Override]
    protected function getFooterWidgets(): array
    {
        $data = $this->data;

        if (
            blank($data['user_id'] ?? null) ||
            blank($data['start_date'] ?? null) ||
            blank($data['end_date'] ?? null)
        ) {
            return [];
        }
        
        return [
            UsersAffiliateOrdersTable::class
        ];
    }
}
