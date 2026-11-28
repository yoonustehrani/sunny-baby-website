<?php

namespace App\Services\Shipping;

use App\Enums\ShipmentPayType;
use App\Models\City;
use Illuminate\Support\Facades\Cache;

class PeykCarrier extends Carrier
{
    public function __construct()
    {
        $this->name = 'پیک موتوری';
        $this->description = 'مخصوص مشهد | تحویل ۲ روز کاری';
        $this->logo_url = asset('images/logo/snappbox-logo.svg');
        $this->pay_type = ShipmentPayType::FREIGHT_FORWARD;
    }

    protected function calculateCost(): int
    {
        return 0;
    }

    public function isActive(): bool
    {
        $mashhadId = Cache::rememberForever(self::class . ':mashhadId', fn() => City::whereName('مشهد')->firstOrFail()->getKey());
        return strval($this->address->city_id) == strval($mashhadId);
    }
}