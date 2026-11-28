<?php

namespace App\Services\Shipping;

use App\Enums\ShipmentPayType;
use App\Models\Address;
use App\Traits\ServiceGeneralMethods;

abstract class Carrier
{
    use ServiceGeneralMethods;
    
    public Address $address;
    public int $weight;
    public bool $free_shipping = false;
    public ShipmentPayType $pay_type;
    abstract public function isActive(): bool;
    abstract protected function calculateCost(): int;

    public function calculate()
    {
        return $this->free_shipping ? 0 : $this->calculateCost();
    }

    public function getShipmentType(): ShipmentPayType
    {
        if (!$this->free_shipping && $this->calculate() == 0) {
            $this->pay_type = ShipmentPayType::FREIGHT_FORWARD;
        }
        return $this->pay_type;
    }

    public function getPriceLabel()
    {
        $total = $this->calculate();
        $label = $this->getShipmentType()->getLabel();
        
        return $total > 0 ? format_price($total) : $label;
    }

    public function setFreeShipping(bool $free)
    {
        $this->free_shipping = $free;
        if($free) {
            $this->pay_type = ShipmentPayType::FREE;
        }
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