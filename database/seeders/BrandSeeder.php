<?php

namespace Database\Seeders;

use App\CSVReader;
use App\Enums\FileType;
use App\Models\Brand;
use App\Models\File;
use App\Models\Image;
use App\Models\Mediable;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $reader = new CSVReader(database_path('seeders/data/brands.csv'), ['q', 's', 'q']);
        $reader->read();
        $records = $reader->getData();
        foreach ($records as $r) {
            $b = new Brand(['name' => $r['name']]);
            $b->save();

            $fullpath = explode('/', $r['image']);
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


            $b->logo()->save(new Mediable([
                'file_id' => $file->id,
                'collection' => 'logo',
                'title' => $b->name,
                'alt' => $b->name
            ]));
        }
    }
}
