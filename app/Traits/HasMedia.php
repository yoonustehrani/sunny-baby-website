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
            // Mediable::whereIn('id', $ids->pluck('id'))->delete();
        });
    }
    public function media()
    {
        return $this->morphMany(Mediable::class, 'mediable');
    }

    public function mediaCollection(string $collection)
    {
        return $this->media()->where('collection', $collection);
    }

    // public function deleteMedia(Media $media): void
    // {
    //     if ($media->mediables()->exists()) {
    //         return;
    //     }

    //     Storage::disk('public')->delete([
    //         $media->getPath(),
    //         $media->getThumbnailPath(),
    //     ]);

    //     $media->delete();
    // }
}
