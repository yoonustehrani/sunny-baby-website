<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

trait HasUniqueSlug
{
    abstract public function getTitleForSlug(): string;
    abstract public function shouldHaveSlug(): bool;
    public static function bootHasUniqueSlug(): void
    {
        static::creating(function(Model $model) {
            if ($model->shouldHaveSlug()) {
                $model->slug = self::getUniqueSlug(
                    str_replace(' ', '-', $model->getTitleForSlug())
                );
            }
        });
    }

    protected static function getHasUniqueSlugQuery(string $slug, string $column)
    {
        $query = static::query()->where($column, $slug);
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

    public static function getUniqueSlug(string $originalSlug, string $column = 'slug'): string
    {
        $i = 1;
        $slug = $originalSlug;
        
        while (self::getHasUniqueSlugQuery($slug, $column)->exists()) {
            $slug = $originalSlug . '-' . $i++;
        }

        return $slug;
    }
}
