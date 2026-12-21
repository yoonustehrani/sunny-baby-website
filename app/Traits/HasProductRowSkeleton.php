<?php

namespace App\Traits;

trait HasProductRowSkeleton
{
    public function placeholder(array $params = [])
    {
        return view('livewire.placeholders.products-row', $params);
    }
}
