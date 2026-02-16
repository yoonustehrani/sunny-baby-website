<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Media extends Model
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
    ];

    public function mediables()
    {
        return $this->hasMany(Mediable::class);
    }

    public function getPath(): string
    {
        return $this->directory . '/' . $this->filename;
    }

    public function getThumbnailPath(): string
    {
        return $this->directory . '/'. $this->thumbnail;
    }

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->getPath());
    }

    public function getThumbnailUrlAttribute(): string
    {
        return asset('storage/' . $this->getThumbnailPath());
    }
}
