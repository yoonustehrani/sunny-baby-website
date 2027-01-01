<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;

trait HasUniqueSlug
{

    public static function bootHasUniqueSlug(): void
    {
        static::saving(function(Model $model) {
            if ($model->isDirty('slug')) {
                $model->slug = self::getUniqueSlug($model->slug);
            }
        });
    }

    protected static function getQuery(string $slug, string $column)
    {
        $query = static::query()->where($column, $slug);
        if (method_exists(static, 'forceDelete')) {
            $query->withTrashed();
        }
        return $query;
    }

    public static function getUniqueSlug(string $originalSlug, string $column = 'slug'): string
    {
        $i = 1;
        $slug = $originalSlug;
        
        while (self::getQuery($slug, $column)->exists()) {
            $slug = $originalSlug . '-' . $i++;
        }

        return $slug;
    }
}
