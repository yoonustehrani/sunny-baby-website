<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mediable extends Model
{
    protected $fillable = [
        'media_id',
        'collection',
        'order',
    ];

    public function media()
    {
        return $this->belongsTo(Media::class);
    }

    public function mediable()
    {
        return $this->morphTo();
    }
}
