<?php

namespace App\Models;

use App\Traits\HasMetaProperty;
use Illuminate\Database\Eloquent\Model;
use Override;

class Shipment extends Model
{
    use HasMetaProperty;

    protected $fillable = ['address_id', 'carrier_class', 'cost'];

    #[Override]
    protected function casts()
    {
        return [
            'shipped_at' => 'datetime'
        ];
    }

    public function address()
    {
        return $this->belongsTo(Address::class);
    }
}
