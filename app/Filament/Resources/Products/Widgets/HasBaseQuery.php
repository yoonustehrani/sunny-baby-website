<?php

namespace App\Filament\Resources\Products\Widgets;

use App\Enums\ProductType;
use App\Models\OrderItem;
use App\Models\Product;
use Livewire\Attributes\Reactive;

trait HasBaseQuery
{
    public Product $record;
    
    #[Reactive]
    public ?string $startDate = null;

    #[Reactive]
    public ?string $endDate = null;

    protected function getBaseQueryClone()
    {
        if ($this->record->type === ProductType::VARIABLE) {
            $variantIds = $this->record->variants()->pluck('id');
            $query = OrderItem::whereIn('product_id', $variantIds);
        } else {
            $query = $this->record->order_items();
        }

        $query->paid()
            ->when($this->startDate, fn ($q) => $q->whereDate($q->qualifyColumn('created_at'), '>=', $this->startDate))
            ->when($this->endDate, fn ($q) => $q->whereDate($q->qualifyColumn('created_at'), '<=', $this->endDate));

        return (clone $query);
    }

    protected function getProducts()
    {
        return $this->record->type === ProductType::VARIABLE 
            ? $this->record->variants()->get()
            : collect([$this->record]);
    }
}