<?php

namespace Database\Seeders;

use App\CSVReader;
use App\Enums\FileType;
use App\Models\Category;
use App\Models\File;
use App\Models\Image;
use App\Models\Mediable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function insertCategories(array $categories, ?int $parent_id = null)
    {
        foreach ($categories as $category) {
            $c = new Category([
                'name' => $category['name'],
                'slug' => slugify($category['name']),
                'parent_id' => $parent_id
            ]);
            $c->save();

            if (! is_null($category['icon'])) {
                $fullpath = explode('/', $category['icon']);
                $filename = array_last($fullpath);
                $file = new File([
                    'directory' => implode(
                        '/',
                        array_filter($fullpath, fn($key) => $key !== array_key_last($fullpath), ARRAY_FILTER_USE_KEY)
                    ),
                    'filename' => $filename,
                    'thumbnail' => $filename,
                    'original_name' => $filename,
                    'type' => FileType::Image
                ]);
                $file->save();

                $c->image()->save(new Mediable([
                    'file_id' => $file->id,
                    'collection' => 'image',
                    'title' => $c->name,
                    'alt' => $c->name
                ]));
            }

            if (isset($category['children']) && count($category['children'])) {
                $this->insertCategories($category['children'], $c->id);
            }
        }
    }
    /**
     * Run the database seeds.
     */
    public function run()
    {
        $data = (new CSVReader(database_path('seeders/data/categories.csv'), [
            'int', 'q', 'q', 'str', 'int', 'q'
        ]))->read()->getData();

        $categories = buildCategoryTree($data, parent_key: 'parent', id_key: 'term_id');
        
        return $this->insertCategories($categories);
    }
}
