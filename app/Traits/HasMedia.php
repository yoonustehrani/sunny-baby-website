<?php

namespace App\Traits;

use App\Models\Mediable;
use Illuminate\Database\Eloquent\Model;

trait HasMedia
{
    public static function bootHasMedia(): void
    {
        static::deleted(function(Model $model) {
            $model->media()->delete();
        });
    }

    public function medium()
    {
        return $this->morphOne(Mediable::class, 'mediable')->with('file');
    }

    public function media()
    {
        return $this->morphMany(Mediable::class, 'mediable')->with('file');
    }

    protected function mediaRelationCollection(string $relationName, string|array $collection)
    {
        $query = $this->{$relationName}();
        if (is_array($collection)) {
            return $query->whereIn('collection', $collection);
        }
        return $query->where('collection', $collection);
    }

    public function mediumCollection(string $collection)
    {
        return $this->mediaRelationCollection('medium', $collection);
    }

    public function mediaCollection(string|array $collection)
    {
        return $this->mediaRelationCollection('media', $collection);
    }
}
