<?php

namespace App\Filament\Resources\AffiliateCommissions\Pages;

use App\Filament\Resources\AffiliateCommissions\AffiliateCommissionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Override;

class EditAffiliateCommission extends EditRecord
{
    protected static string $resource = AffiliateCommissionResource::class;

    #[Override]
    public function getRecordTitle(): string|Htmlable
    {
        return 'پورسانت';
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
