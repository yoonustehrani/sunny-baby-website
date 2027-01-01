<?php

namespace App\Traits;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

trait HasUniqueTrackingCode
{
    public static function bootHasUniqueTrackingCode(): void
    {
        static::creating(function (Model $model) {
            $model->tracking_code ??= self::generateTrackingCode();
        });
        // static::created(function(Model $model) {
        //     $code = static::generateTrackingCode($model->getKey());
        //     $i = 0;
        //     while (static::where('tracking_code', $code)->exists()) {
        //         $n = (string) $i++;
        //         $code = $code . str($n)->padLeft(2, '0');
        //     }
        //     $model->tracking_code = $code;
        //     $model->save();
        // });
    }

    protected static function generateTrackingCode()
    {
        do {
            $code = jalali(now())->format('%m%y')
                . random_int(100, 999)
                . random_int(10000, 99999);

        } while (
            self::getHasUniqueTrackingCodeQuery()
                ->where('tracking_code', $code)
                ->exists()
        );

        return $code;
    }

    protected static function getHasUniqueTrackingCodeQuery()
    {
        $query = static::query();
        $usesSoftDeletes = in_array(
            SoftDeletes::class,
            class_uses_recursive(static::class),
            true
        );
        if ($usesSoftDeletes) {
            $query->withTrashed();
        }
        return $query;
    }
}