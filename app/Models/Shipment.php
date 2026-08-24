<?php

namespace App\Models;

use App\Facades\Shipping;
use App\Traits\HasMetaProperty;
use Illuminate\Database\Eloquent\Model;
use Override;

class Shipment extends Model
{
    use HasMetaProperty;

    protected $fillable = ['address_id', 'carrier_class', 'cost', 'discount'];

    #[Override]
    protected function casts()
    {
        return [
            'shipped_at' => 'datetime'
        ];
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
