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
        return 'uploads/' . $this->directory;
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
        return asset('storage/' . $this->getPath());
    }

    public function getThumbnailUrlAttribute(): string
    {
        return asset('storage/' . $this->getThumbnailPath());
    }

    public function generateThumbnail(): string
    {
        if ($this->thumbnail) {
            return $this->getThumbnailPath();
        }
        $disk = Storage::disk('public');
        $originalFullPath = $disk->path($this->getPath());

        $img = ImageManager::gd()->read($originalFullPath);

        $img = $img->scale(height: 200)
            ->encode(new WebpEncoder(quality: 80));

        $thumbnailPath = preg_replace('/(\.[^.]+)$/', '_thumb.webp', $this->getPath());
        $img->save($disk->path($thumbnailPath));

        return str($thumbnailPath)->chopStart($this->getDirectory())->chopStart('/');
    }
}
