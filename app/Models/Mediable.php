<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mediable extends Model
{
    protected $fillable = [
        'file_id',
        'collection',
        'order',
        'title',
        'alt'
    ];

    public function file()
    {
        return $this->belongsTo(File::class);
    }

    public function mediable()
    {
        return $this->morphTo();
    }
}
