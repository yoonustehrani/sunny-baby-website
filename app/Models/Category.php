<?php

namespace App\Models;

use App\Traits\HasMedia;
use App\Traits\HasUniqueSlug;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Override;

class Category extends Model
{
    use HasUniqueSlug, HasMedia, SoftDeletes;
    
    protected $fillable = ['name', 'slug', 'parent_id'];

    public static $topCategoriesCacheKey = 'categories:top-collection';

    #[Override]
    protected static function booted()
    {
        static::saving(function(Category $category) {
            $category->slug = str_replace(' ', '-', $category->name);
        });
    }
    
    public function products()
    {
        return $this->belongsToMany(Product::class);
    }

    // Recursive children
    public function childrenRecursive()
    {
        return $this->children()->with('childrenRecursive', 'image');
    }

    public function image()
    {
        return $this->mediumCollection('image');
    }

    // Each category may have many children
    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    // Each category may belong to a parent
    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    /**
     * Get IDs of all parent categories up to the root.
     */
    public function getAncestorIds(): array
    {
        $ancestors = [];
        $current = $this->parent;

        while ($current) {
            $ancestors[] = $current->id;
            $current = $current->parent;
        }

        return $ancestors;
    }

    public static function getTop(): Collection
    {
        return Cache::rememberForever(
            self::$topCategoriesCacheKey,
            fn() => Category::with('image.file')->whereNull('parent_id')->get()
        );
    }

    public static function getChildren(int $parentId): Collection
    {
        return Cache::rememberForever(
            self::getChildrenCacheKey($parentId),
            fn() => Category::with('image.file')->where('parent_id', $parentId)->get()
        );
    }

    public static function getChildrenCacheKey(int $parentId)
    {
        return 'subcategories@cat-' . $parentId;
    }
}
