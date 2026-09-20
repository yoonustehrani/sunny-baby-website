<?php

namespace App\Filament\Resources\Discounts\Pages;

use App\Filament\Resources\Discounts\DiscountResource;
use App\Filament\Resources\Discounts\Schemas\CreateDiscountForm;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Override;

class CreateDiscount extends CreateRecord
{
    protected static string $resource = DiscountResource::class;

    #[Override]
    public function form(Schema $schema): Schema
    {
        return CreateDiscountForm::configure($schema);
    }
}
