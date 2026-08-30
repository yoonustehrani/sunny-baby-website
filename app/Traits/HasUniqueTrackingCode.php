<?php

namespace App\Traits;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;

trait HasUniqueTrackingCode
{
    public static function bootHasUniqueTrackingCode(): void
    {
        static::created(function(Model $model) {
            $code = static::generateTrackingCode($model->getKey());
            $i = 0;
            while (static::where('tracking_code', $code)->exists()) {
                $n = (string) $i++;
                $code = $code . str($n)->padLeft(2, '0');
            }
            $model->tracking_code = $code;
            $model->save();
        });
    }

    protected static function generateTrackingCode(string|int $id)
    {
        $id = (string) $id;
        switch (static::class) {
            case Transaction::class:
                return jalali(now())->format('%d%m%y') . $id;
            default:
                return str($id)->padLeft(4, '0')->value();
        }
    }
}