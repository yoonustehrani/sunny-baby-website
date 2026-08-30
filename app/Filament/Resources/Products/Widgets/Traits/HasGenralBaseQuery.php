<?php

namespace App\Filament\Resources\Products\Widgets\Traits;

use App\Models\OrderItem;
use Livewire\Attributes\Reactive;

trait HasGenralBaseQuery
{   
    #[Reactive]
    public ?string $startDate = null;

    #[Reactive]
    public ?string $endDate = null;

    #[Reactive]
    public ?array $categories = null;

    // protected function getProductsQueryClone()
    // {
    //     $query = 
    // }

    protected function getBaseQueryClone()
    {
        $query = OrderItem::query();

        $query->paid()
            ->when($this->startDate, fn ($q) => $q->whereDate($q->qualifyColumn('created_at'), '>=', $this->startDate))
            ->when($this->endDate, fn ($q) => $q->whereDate($q->qualifyColumn('created_at'), '<=', $this->endDate));

        if ($this->categories) {
            $cats = $this->categories;
            $query->whereHas('product', function ($q) use ($cats) {
                $q->whereHas('categories', function ($q1) use ($cats) {
                    $q1->whereIn('id', $cats);
                });
                // ->orWhereHas('parent', function ($q2) use ($cats) {
                //     $q2->whereHas('categories', function ($q21) use ($cats) {
                //         $q21->whereIn('id', $cats);
                //     });
                // })
            });
        }

        return (clone $query);
    }

    // protected function getProducts()
    // {
    //     return $this->record->type === ProductType::VARIABLE 
    //         ? $this->record->variants()->get()
    //         : collect([$this->record]);
    // }
}