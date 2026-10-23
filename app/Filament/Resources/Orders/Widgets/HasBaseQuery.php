<?php

namespace App\Filament\Resources\Orders\Widgets;

use App\Enums\ProductType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Livewire\Attributes\Reactive;

trait HasBaseQuery
{   
    #[Reactive]
    public ?string $startDate = null;

    #[Reactive]
    public ?string $endDate = null;

    #[Reactive]
    public ?array $orderStatus = null;

    #[Reactive]
    public ?array $orderType = null;

    #[Reactive]
    public null|int|string $userId = null;

    protected function getBaseQueryClone()
    {
        $query = Order::query()
        // $query->paid()
            ->when($this->startDate, fn ($q) => $q->whereDate($q->qualifyColumn('created_at'), '>=', $this->startDate))
            ->when($this->endDate, fn ($q) => $q->whereDate($q->qualifyColumn('created_at'), '<=', $this->endDate))
            ->when($this->orderStatus, fn($q) => $q->whereIn('status', $this->orderStatus))
            ->when($this->orderType, fn($q) => $q->whereIn('type', $this->orderType))
            ->when($this->userId, fn($q) => $q->where('user_id', $this->userId));

        return (clone $query);
    }
}