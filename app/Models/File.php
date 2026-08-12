<?php

namespace App\Models;

use App\Enums\FileType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Override;

class File extends Model
{
    protected $fillable = [
        'directory',
        'filename',
        'thumbnail',
        'original_name',
        'mime_type',
        'size',
        'width',
        'height',
        'type'
    ];

    public $appends = ['url', 'thumbnail_url'];

    #[Override]
    public function casts()
    {
        return [
            'type' => FileType::class
        ];
    }

    public function mediables()
    {
        return $this->hasMany(Mediable::class);
    }

    protected function getDirectory(): string
    {
        return $this->directory;
    }

    public function getPath(): string
    {
        return $this->getDirectory() . '/' . $this->filename;
    }

    public function getThumbnailPath(): string
    {
        return $this->getDirectory() . '/'. $this->thumbnail;
    }

    public function getUrlAttribute(): string
    {
        return asset($this->getPath());
    }

    public function getThumbnailUrlAttribute(): string
    {
        return asset($this->getThumbnailPath());
    }

    public function generateThumbnail(): string
    {
        if ($this->thumbnail) {
            return $this->getThumbnailPath();
        }
        $disk = Storage::disk('public');
        $usedPath = str($this->getPath())->chopStart('storage/');
        $originalFullPath = $disk->path($usedPath);

        $img = ImageManager::gd()->read($originalFullPath);

        $img = $img->scale(height: 200)
            ->encode(new WebpEncoder(quality: 80));

        $thumbnailPath = preg_replace('/(\.[^.]+)$/', '_thumb.webp', $usedPath);
        $img->save($disk->path($thumbnailPath));

        $usedDir = implode('/', array_slice(explode('/', $usedPath), 0, -1));
        
        return str($thumbnailPath)->chopStart($usedDir)->chopStart('/')->value();
    }
}
