<?php

namespace App\Models;

use App\Traits\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasUniqueSlug;
    
    protected $fillable = ['name', 'slug', 'parent_id'];
    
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
        return $this->belongsTo(Image::class);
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
}
