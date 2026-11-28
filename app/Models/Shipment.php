<?php

namespace App\Models;

use App\Enums\ShipmentPayType;
use App\Facades\Shipping;
use App\Traits\HasMetaProperty;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Override;

class Shipment extends Model
{
    use HasMetaProperty;

    protected $fillable = ['address_id', 'pay_type', 'carrier_class', 'cost', 'discount'];


    #[Override]
    protected static function booted()
    {
        static::updating(function(Shipment $shipment) {
            if (!$shipment->carrier_class) {
               $shipment->cost = 0;
               $shipment->discount = 0; 
            }
        });
    }

    #[Override]
    protected function casts()
    {
        return [
            'shipped_at' => 'datetime',
            'pay_type' => ShipmentPayType::class
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function getMethod()
    {
        return $this->carrier_class ? Shipping::carrier($this->carrier_class) : null;
    }

    public function address()
    {
        return $this->belongsTo(Address::class);
    }

    public function getTotalAttribute()
    {
        return intval($this->const) - intval($this->discount);
    }
}
