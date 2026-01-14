<?php

namespace App\Services\Shipping;

use App\Models\Address;
use App\Traits\ServiceGeneralMethods;

abstract class Carrier
{
    use ServiceGeneralMethods;
    
    public Address $address;
    public int $weight;
    abstract public function isActive(): bool;
    abstract public function calculate(): int;
    abstract public function getPriceLabel(): string;

    public function setAddress(Address $address): static
    {
        $this->address = $address;
        return $this;
    }

    public function setWeight(int $weight)
    {
        $this->weight = $weight;
        return $this;
    }
}