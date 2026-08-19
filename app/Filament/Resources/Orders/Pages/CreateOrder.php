<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Schemas\CreateOrderForm;
use App\Models\Product;
use App\Services\OrderService;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Override;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    #[Override]
    public function form(Schema $schema): Schema
    {
        return CreateOrderForm::configure($schema);
    }

    // #[Override]
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['type'] = OrderType::ADMIN_ORDER;
        $data['status'] = OrderStatus::PENDING;
        // dd($this->form->get());
        return $data;
    }

    #[Override]
    public function canCreateAnother(): bool
    {
        return false;
    }
}
