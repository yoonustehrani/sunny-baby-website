<?php

namespace App\Traits;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

trait HasMedia
{
    public function media()
    {
        return $this->morphToMany(Media::class, 'mediable')
            ->withPivot(['collection', 'order'])
            ->orderBy('order');
    }

    public function mediaCollection(string $collection)
    {
        return $this->media()->wherePivot('collection', $collection);
    }

    public function deleteMedia(Media $media): void
    {
        if ($media->mediables()->exists()) {
            return;
        }

        Storage::disk('public')->delete([
            $media->getPath(),
            $media->getThumbnailPath(),
        ]);

        $media->delete();
    }
}
