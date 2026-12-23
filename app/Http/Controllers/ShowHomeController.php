<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ShowHomeController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        $title = Setting::getConfig('general')['title'] ?? "بدون عنوان";
        return view('home', [
            'categories' => Cache::remember('home-categories', 60 * 60, fn() => \App\Models\Category::limit(3)->whereNull('parent_id')->get()),
            'brands' => Cache::remember('home-brands', 60 * 60, fn() => \App\Models\Brand::limit(20)->with('logo.file')->get()),
            'attributes' => [
                'sex' => Cache::remember('home-sex-attribute', 60 * 60, fn() => \App\Models\Feature::where('can_be_filtered', true)->whereLabel('جنسیت')->with('variables')->first()),
                'color' => Cache::remember('home-color-attribute', 60 * 60, fn() => \App\Models\Feature::where('can_be_filtered', true)->whereLabel('رنگ')->with('variables')->first()),
            ],
            'title' => $title
        ]);
    }
}
