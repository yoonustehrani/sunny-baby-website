<?php

namespace Database\Seeders;

use App\CSVReader;
use App\Enums\OptionContentType;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Descriptor;
use App\Models\Feature;
use App\Models\FeatureVariable;
use App\Models\File;
use App\Models\Mediable;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $csvPath = 'seeders/data/wc-product-export.csv';

        $this->command->line('Reading ' . $csvPath . ' ...', 'info');
        $csv = (new CSVReader(database_path($csvPath), []))
            ->read();
        $data = $csv->getData();
        $keys = $this->getKeys();
        $images = [];
        $this->command->line("Extracting paths of images ...", 'info');
        collect($data)->map(fn($x) => trim($x[$keys['images']]))->each(function (string $value) use (&$images) {
            $files = array_filter(explode(', ', $value));
            foreach ($files as $file) {
                if (! in_array($file, $images)) {
                    array_push($images, $file);
                }
            }
        });
        $this->command->line("Writing images in csv file ...", 'info');
        file_put_contents(
            database_path('/seeders/data/images.csv'),
            "url\n".implode("\n", $images)
        );
        
        $this->command->line("Processing image insertions  ...", 'info');
        Artisan::call(command: 'app:download-list-of-files', outputBuffer: $this->command->getOutput());
        $this->command->newLine();

        $this->command->line("Processing image thumbnails ...", 'info');
        Artisan::call('app:make-thumbnails', outputBuffer: $this->command->getOutput());
        $this->command->newLine();

        $headers = array_keys($data[0]);
        $last_n = $headers[count($headers) - 1];
        $matches = [];
        preg_match('/[0-9]{1}/', $last_n, $matches);
        $last_n = intval($matches[0]);

        $this->command->line('preparing variable products', 'comment');
        $variable_products_data = $this->getPreparedDataset(
            collection: collect($data)->where($keys['type'], 'variation'),
            last_n: $last_n
        );

        $this->command->line('preparing simple products', 'comment');
        $products_data = $this->getPreparedDataset(
            collect($data)->where($keys['type'], '!=', 'variation'),
            $last_n
        );

        try {
            DB::beginTransaction();
            $this->command->line('Inserting products: ' . $variable_products_data->count(), 'info');
            $bar = $this->command->getOutput()->createProgressBar($variable_products_data->count());
            foreach ($products_data as $sp) {
                if ($sp['type'] === ProductType::VARIABLE) {
                    $sp['variants'] = $variable_products_data->whereIn('parent', [$sp['id'], $sp['sku']]);
                }
                $this->insertProduct($sp);
                $bar->advance();
            }
            $bar->finish();
            $bar->clear();
            $this->command->line('done.', 'comment');
            unset($bar);

            $featured_products_data = $products_data->filter(fn($p) => ! empty($p['featured_products']));
            $this->command->line('Inserting featured products: ' . $featured_products_data->count(), 'info');
            $bar = $this->command->getOutput()->createProgressBar($featured_products_data->count());
            foreach ($featured_products_data as $product) {
                try {
                    $featured_products = Product::whereIn('imported_id', $product['featured_products'])->get();
                } catch (\Throwable $th) {
                    dd($product['featured_products']);
                    throw $th;
                }
                $p = Product::where('imported_id', $product['id'])->first();
                if ($p) {
                    $p->featured_products()->sync($featured_products);
                    $bar->advance();
                }
            }
            $bar->finish();
            $bar->clear();
            $this->command->line('done.', 'comment');
            unset($bar);

            $this->command->line('Assigning categories to product variants.', 'info');
            $variableProducts = Product::whereType(ProductType::VARIABLE)->with('variants', 'categories')->get();
            foreach ($variableProducts as $v) {
                foreach ($v->variants as $p) {
                    $p->categories()->sync($v->categories->pluck('id'));
                }
            }
            $this->command->line('done.', 'comment');
            DB::commit();
        } catch (\Throwable $th) {
            DB::rollBack();
            throw $th;
        }

        $this->command->line('Clearing Cache');
        Artisan::call('cache:clear');
        // $this->command->line('Processing Laravel Scout import', 'info');
        // Artisan::call("scout:flush", ['model' => 'App\Models\Product']);
        // Artisan::call("scout:import", ['model' => 'App\Models\Product']);
    }

    protected function getPreparedDataset(Collection $collection, int $last_n)
    {
        $keys = $this->getKeys();
        return $collection->map(function (array $item) use ($keys, $last_n) {
            $images = [];
            $urls = explode(', ', $item[$keys['images']]);
            foreach ($urls as $url) {
                $url = trim($url);
                if ($url) {
                    $path = preg_replace('#^https?://[^/]+#', '', $url);
                    $filename = substr(str_replace('/', '-', $path), 1, strlen($path));
                    array_push($images, $filename);
                }
            }
            $item[$keys['images']] = $images;

            $categories = [];
            $cats = explode(', ', $item[$keys['categories']]);
            foreach ($cats as $cat) {
                $all_cats = array_map('trim', explode('>', $cat));
                array_push($categories, ...$all_cats);
            }
            $item[$keys['categories']] = $categories;
            $english_keys = array_filter(
                array_map(fn($farsiKey) => array_search($farsiKey, $keys), array_keys($item))
            );
            $results = [];
            foreach ($english_keys as $key) {
                $results[$key] = $item[$keys[$key]];
            }

            $results['parent'] = $results['parent'] ? str_replace('id:', '', $results['parent']) : null;

            $results['type'] = match ($results['type']) {
                'simple' => ProductType::SIMPLE,
                'variable' => ProductType::VARIABLE,
                'variation' => ProductType::VARIANT
            };

            $attr_options = [];
            for ($i=1; $i <= $last_n; $i++) { 
                $attr_options[] = [
                    'attribute' => $this->filterAttribute($item[str_replace(':n', $i, $keys['feature_n_name'])]),
                    'option_value' => $this->filterOptionValue($item[str_replace(':n', $i, $keys['feature_n_values'])]),
                    'display' => boolval($item[str_replace(':n', $i, $keys['feature_n_display'])]),
                    'global' => boolval($item[str_replace(':n', $i, $keys['feature_n_global'])])
                ];
            }
            
            $results['attribute_options'] = array_filter($attr_options, fn($attr) => $attr['attribute'] != null);

            if ($results['featured_products'] != null && $results['type'] !== ProductType::VARIANT) {
                $results['featured_products'] = collect(explode(', ', $results['featured_products']))
                    ->map(fn($z) => str_replace('id:', '', $z))
                    ->unique()
                    // ->filter(fn($z) => ! str_contains($z, '-'))
                    ->toArray();
            }

            return $results;
        });
    }

    protected function getKeys(): array
    {
        return [
            'type' => 'نوع',
            'id' => 'شناسه',
            'title' => 'نام',
            'description' => 'توضیحات',
            'images' => 'تصاویر',
            'parent' => 'مادر',
            'stock' => 'انبار',
            'low_stock_count' => 'کمبود موجودی انبار',
            'discounted_price' => 'قیمت فروش ویژه',
            'price' => 'قیمت عادی',
            'categories' => 'دستهها',
            'tags' => 'برچسبها',
            'weight' => "وزن (گرم)",
            'featured_products' => 'تشویق برای خرید بیشتر',
            'reviews_allowed' => "آیا به مشتری اجازه نوشتن نقد داده شود؟",
            'feature_n_name'  => 'نام :n صفت',
            'feature_n_values' => 'مقدار(های) :n صفت',
            'feature_n_display'  => 'نمایان بودن :n صفت',
            'feature_n_global' => "صفت :n سراسری",
            'sku' => 'شناسه محصول'
        ];
    }

    protected function insertProduct(array $sp) {
        /**
         * @var \App\Models\Product $product
         */
        $product = Product::where('imported_id', $sp['id'])->first() ?: new Product();

        $product->fill([
            'title' => $sp['title'],
            'sku' => $sp['sku'] ?: null,
            'description' => str_replace('\\n', '<br>', $sp['description']),
            'stock' => intval($sp['stock']),
            'low_stock_count' => intval($sp['low_stock_count']),
            'weight' => $sp['weight'] ?: null,
            'type' => $sp['type'],
            'imported_id' => $sp['id'],
            'price' => $sp['price'] ?: null,
            'discounted_price' => $sp['discounted_price'] ?: null
        ]);
        $product->affiliate_price = $product->price ? ($product->price * 0.95) : null;
        if (isset($sp['variants'])) {
            $product->stock = collect($sp['variants'])->map(fn($x) => intval($x['stock']))->sum();
        }
        if ($product->type !== ProductType::VARIANT) {
            $product->slug = str_replace(' ', '-', trim(mb_substr($sp['title'], 0, 60)));
        }
        if ($product->type === ProductType::VARIANT) {
            $parent = Product::where('imported_id', $sp['parent'])->orWhere('sku', $sp['parent'])->first();
            $product->parent_id = $parent->id;
        }
        $product->save();

        $image_names = array_map(fn(string $url) => basename($url), $sp['images']);
        $images = File::where('directory', 'storage/imported')->whereIn('filename', $image_names)->get();
        if ($product->type === ProductType::VARIANT) {
            if (isset($images[0])) {
                $file = $images[0];
                $product->cover_image()->save(new Mediable([
                    'file_id' => $file->id,
                    'collection' => 'cover-image',
                    'title' => $product->title,
                    'alt' => $product->title
                ]));
            }
        } else {
            for ($i=0; $i < count($images); $i++) { 
                $file = $images[$i];
                if ($i < 2) {
                    $product->cover_images()->save(new Mediable([
                        'file_id' => $file->id,
                        'collection' => 'cover-images',
                        'title' => $product->title,
                        'alt' => $product->title
                    ]));
                }
                $product->gallery()->save(new Mediable([
                    'file_id' => $file->id,
                    'collection' => 'gallery',
                    'title' => $product->title,
                    'alt' => $product->title
                ]));
            }
        }

        $categories = Category::whereIn('name', $sp['categories'])->get();
        $product->categories()->sync($categories);

        $sp['features'] = $sp['attribute_options'];

        if ($sp['type'] === ProductType::VARIABLE) {
            $variable_attrs = collect($sp['variants'])->map(fn($x) => array_map(fn($z) => $z['attribute'], $x['attribute_options']))->flatten()->unique()->toArray();
            $item_variable_attrs = array_filter($sp['attribute_options'], function ($y) use($variable_attrs) {
                return in_array($y['attribute'], $variable_attrs);
            });
            foreach ($item_variable_attrs as $attribute_option) {
                if (in_array($attribute_option['attribute'], $variable_attrs)) {                    
                    foreach (explode(', ', $attribute_option['option_value']) as $sub_option) {
                        $sp['features'][] = [
                            'attribute' => $this->filterAttribute($attribute_option['attribute']),
                            'option_value' => urldecode($sub_option),
                            'display' => true,
                            'global' => true
                        ];
                    }
                }
            }
        }

        if ($sp['type'] === ProductType::VARIANT) {
            $sp['features'] = $sp['attribute_options'];
        }

        if ($sp['type'] !== ProductType::VARIANT) {
            $sp['descriptors'] = array_filter($sp['attribute_options'], fn($option) => !$option['global'] && !str_contains($option['option_value'], ','));

            foreach ($sp['descriptors'] as $option) {
                $product->descriptors()->create(['label' => trim(str_replace(':', '', $option['attribute'])),'content' => $option['option_value']]);
            }

            $sp['features'] = array_filter($sp['features'], fn($option) => $option['global'] && !str_contains($option['option_value'], ','));
        }

        foreach (collect($sp['features'])->groupBy('attribute') as $attribute => $options) {
            $feature = Feature::firstOrCreate(
                ['label' => $attribute],
                ['option_content_type' => OptionContentType::SIMPLE, 'can_be_filtered' => false]
            );
            $pf = null;
            if ($sp['type'] === ProductType::VARIABLE) {
                $pf = $product->features()->firstOrCreate(
                    ['feature_id' => $feature->id],
                    ['use_for_variants' => count($options) > 1 ? true : false]
                );
            }
            foreach ($options as $option) {
                if ($option['global'] || $sp['type'] == ProductType::VARIANT) {
                    if ($feature['option_content_type'] === OptionContentType::COLOR) {
                        if ($option['option_value']) {
                            $option['option_value'] = str_replace('-', ' ', $option['option_value']);
                        }
                        $option['option_value'] = match ($option['option_value']) {
                            'ابی' => 'آبی',
                            'مشکی' => 'سیاه',
                            'سورمه ای' => 'سرمه ای',
                            default => $option['option_value']
                        };
                    }
                    $attribute_option = FeatureVariable::firstOrCreate(
                        [
                            'feature_id' => $feature->id,
                            'label' => $option['option_value']
                        ],
                        [
                            'content' => $option['option_value']
                        ]
                    );
                    try {
                        $product->variables()->attach($attribute_option);
                        if ($pf) {
                            $pf->variables()->attach($attribute_option);
                        }
                    } catch (\Throwable $th) {
                        throw $th;
                        // dd($sp['attribute_options'], $attribute_option->toArray());
                    }
                }
            }   
        }

        if (isset($sp['variants'])) {
            foreach ($sp['variants'] as $variant_product) {
                $this->insertProduct($variant_product);
            }
        }
    }

    protected function filterAttribute(?string $attribute)
    {
        if (! is_string($attribute)) {
            return $attribute;
        }
        $attribute = trim($attribute);
        if (str_contains($attribute, 'pa_')) {
            return str_replace('pa_', '', $attribute);
        }
        return $attribute;
    }

    protected function filterOptionValue(?string $v)
    {
        if (! is_string($v)) {
            return $v;
        }
        return urldecode($v);
    }
}
