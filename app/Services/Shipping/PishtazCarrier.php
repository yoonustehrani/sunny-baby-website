<?php

namespace App\Services\Shipping;

use App\Facades\Cart;
use App\Models\Setting;
use Exception;

class PishtazCarrier extends Carrier
{
    protected array $config;

    public function __construct()
    {
        $this->name = 'پست پیشتاز';
        $this->description = 'تحویل ۷ الی ۱۰ روز کاری';
        $this->logo_url = asset('images/logo/ips-logo.png');
        $config = Setting::getConfig('pishtaz[weight_prices]');
        if (! $config) {
            throw new Exception('نرخ های پست پیشتاز تنظیم نشده اند.');
        }
        $this->config = $config;
    }

    protected function getConfig(): array
    {
        return $this->config;
    }

    protected function calculateCost(): int
    {
        $weight = $this->weight;
        $cost = 0;

        $config = $this->getConfig();
        
        $cost = collect($config)
            ->sortBy('weight')
            ->first(fn ($item) => $item['weight'] >= $weight)['price'] ?? 0;

        return $cost;
    }
    
    public function isActive(): bool
    {
        $config = $this->getConfig();

        $maxWeight = collect($config)
            ->sortByDesc('weight')
            ->first()->weight ?? 0;

        if ($this->weight > $maxWeight) {
            $this->description = 'هزینه ارسال درب منزل دریافت می شود.';
        }
        if ($this->free_shipping) {
            $this->description = 'تحویل ۷ الی ۱۰ روز کاری';
        }
        return true;
    }
}