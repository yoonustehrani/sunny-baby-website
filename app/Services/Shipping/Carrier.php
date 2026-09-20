<?php

namespace App\Services\Shipping;

use App\Models\Address;
use App\Traits\ServiceGeneralMethods;

abstract class Carrier
{
    use ServiceGeneralMethods;
    
    public Address $address;
    public int $weight;
    public bool $free_shipping = false;
    abstract public function isActive(): bool;
    abstract protected function calculateCost(): int;

    public function calculate()
    {
        return $this->free_shipping ? 0 : $this->calculateCost();
    }

    public function getPriceLabel()
    {
        $total = $this->calculate();
        $label = $this->free_shipping ? 'ارسال رایگان' : 'پس کرایه';
        
        return $total > 0 ? format_price($total) : $label;
    }

    public function setFreeShipping(bool $free)
    {
        $this->free_shipping = $free;
        return $this;
    }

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