<?php

namespace App\Http\Controllers;

use App\Models\Media;
use Illuminate\Http\Request;

class ApiMediaController extends Controller
{
    public function index()
    {
        $query = Media::query();

        return $query->get(['id', 'thumbnail', 'directory']);
    }
}
