<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasUniqueTrackingCode
{
    public static function bootHasUniqueTrackingCode(): void
    {
        static::created(function(Model $model) {
            $id = (string) $model->getKey();
            $code = jalali(now())->format('%d%m%y') . str($id)->padLeft(3, '0');
            $i = 0;
            while (static::where('tracking_code', $code)->exists()) {
                $n = (string) $i++;
                $code = $code . str($n)->padLeft(2, '0');
            }
            $model->tracking_code = $code;
            $model->save();
        });
    }
}