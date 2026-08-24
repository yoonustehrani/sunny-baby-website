<?php

namespace App\Services\Shipping;

use App\Facades\Cart;
use App\Models\Setting;
use Exception;

class PishtazCarrier extends Carrier
{
    public function __construct()
    {
        $this->name = 'پست پیشتاز';
        $this->description = 'تحویل ۷ الی ۱۰ روز کاری';
        $this->logo_url = asset('images/logo/ips-logo.png');
    }

    public function calculate(): int
    {
        $weight = $this->weight;
        $cost = 0;

        $config = Setting::getConfig('pishtaz[weight_prices]');
        
        if (! $config) {
            throw new Exception('نرخ های پست پیشتاز تنظیم نشده اند.');
        }

        $cost = collect($config)
            ->sortBy('weight')
            ->first(fn ($item) => $item['weight'] >= $weight)['price'] ?? 0;

        return $cost;
		// $weight /= 1000;
        
		// switch (true) {
		// 	case $weight <= 0.4:
		// 		$cost = 40;
		// 		break;
		// 	case $weight <= 0.8:
		// 		$cost = 50;
		// 		break;
		// 	case $weight <= 1.2:
		// 		$cost = 60;
		// 		break;
		// 	case $weight <= 1.6:
		// 		$cost = 70;
		// 		break;
		// 	case $weight <= 2:
		// 		$cost = 80;
		// 		break;
		// 	case $weight > 2:
		// 		$cost = 0;
		// 		break;
		// }
    }

    public function getPriceLabel(): string
    {
        $total = $this->calculate();
        return $total > 0 ? format_price($total) : 'پس کرایه';
    }
    
    public function isActive(): bool
    {
        if ($this->weight > 2000) {
            $this->description = 'هزینه ارسال درب منزل دریافت می شود.';
        }
        return true;
    }
}