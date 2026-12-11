<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Override;

class Setting extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $primaryKey = 'name';

    public $timestamps = false;

    protected $fillable = ['name', 'value'];


    public function value(): Attribute
    {
        return Attribute::make(
            get: fn() => unserialize($this->attributes['value']),
            set: fn($value) => serialize($value)
        );
    }

    public function getCacheKey(): string
    {
        return "sitesettings.{$this->name}";
    }

    #[Override]
    protected static function booted()
    {
        static::saved(function(Setting $setting) {
            if ($setting->wasChanged('value')) {
                $key = $setting->getCacheKey();
                Cache::forget($key);
                Cache::rememberForever($key, function() use($setting) {
                    return self::query()->whereName($setting->name)->first()?->value ?: null;
                });
            }
        });
        static::deleted(function(Setting $setting) {
            Cache::forget($setting->getCacheKey());
        });
    }

    public static function getConfig(string $name)
    {
        return Cache::rememberForever("sitesettings.{$name}", function() use($name) {
            return self::query()->whereName($name)->first()?->value ?: null;
        });
    }
}
