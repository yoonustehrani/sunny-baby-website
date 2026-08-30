<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductDescriptor extends Model
{
    protected $fillable = ['label', 'content'];

    public $timestamps = false;
}
