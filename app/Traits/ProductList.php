<?php

namespace App\Traits;

use Exception;
use App\Models\{Category, Feature, Product};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\{CursorPaginator, LengthAwarePaginator, Paginator};
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

trait ProductList
{
    use WithPagination, SearchProducts;

    public $filters = [];

    protected $queryString = ['filters'];

    #[Url(except: [])]
    public $cats = [];

    #[Url(except: false)]
    public bool $onlyInStock = false;

    #[Url(except: 'featured')]
    public ?string $orderBy = 'featured';

    public function mount()
    {
        // Make sure query string filters are arrays.
        foreach ($this->filters as $key => $val) {
            if (!is_array($val)) {
                $this->filters[$key] = explode(',', $val);
            }
        }
    }

    public function setOrderBy(string $key): void
    {
        $this->orderBy = $key;
        $this->updated('orderBy', $this->orderBy);
    }

    public function toggleFilter($attributeId, $optionId): void
    {
        $options = $this->filters[$attributeId] ?? [];

        if (in_array($optionId, $options)) {
            $this->filters[$attributeId] = array_diff($options, [$optionId]);
        } else {
            $this->filters[$attributeId][] = $optionId;
        }

        // Cleanup empty attributes.
        if (empty($this->filters[$attributeId])) {
            unset($this->filters[$attributeId]);
        }

        if (method_exists($this, 'updated')) {
            $this->updated('filters', $this->filters);
        }
    }

    public function isFilterSelected($attributeId, $optionId): bool
    {
        return isset($this->filters[$attributeId])
            && in_array($optionId, $this->filters[$attributeId]);
    }

    public function isCategorySelected($categoryId): bool
    {
        return isset($this->cats)
            && in_array($categoryId, $this->cats);
    }

    /**
     * Contains only the filtering conditions.
     *
     * This query intentionally does NOT:
     * - calculate min_price/max_price
     * - join product variants for price aggregation
     * - paginate
     *
     * It is used as the base for both the product listing and metadata.
     */
    protected function productFilterQuery()
    {
        $ids = null;

        if (strlen($this->search) > 2) {
            $ids = $this->getSearchResults(true);
        }

        $query = Product::query()->forShopList();

        if (isset($this->category)) {
            $query = $this->category->products()->forShopList();
        }

        return $query
            ->when($this->onlyInStock, function ($query) {
                $query->where(function ($q) {
                    // Parent itself is in stock.
                    $q->where('products.stock', '>', 0)

                        // Or at least one variant is in stock.
                        ->orWhereHas('variants', function ($v) {
                            $v->where('stock', '>', 0);
                        });
                });
            })

            ->when($ids, function ($query) use ($ids) {
                $query->whereIn('products.id', $ids);
            })

            ->when($this->cats, function ($query) {
                $query->whereHas('categories', function ($cat) {
                    $cat->whereIn('categories.id', $this->cats);
                });
            })

            ->when($this->filters, function ($query) {
                foreach ($this->filters as $options) {
                    $query->whereHas('variables', function (Builder $sub) use ($options) {
                        $sub->whereIn(
                            $sub->qualifyColumn('id'),
                            $options
                        );
                    });
                }
            })

            ->when(
                isset($this->brand) && $this->brand !== '',
                function ($query) {
                    $query->ofBrand($this->brand);
                }
            );
    }

    /**
     * Lightweight product query for metadata.
     *
     * Only product IDs are selected.
     */
    protected function filteredProductIdsQuery()
    {
        return $this->productFilterQuery()
            ->select('products.id');
    }

    /**
     * Lightweight product query for metadata that also needs brand_id.
     */
    protected function filteredProductsWithBrandQuery()
    {
        return $this->productFilterQuery()
            ->select(
                'products.id',
                'products.brand_id'
            );
    }

    /**
     * Full product query used by the paginated product list.
     *
     * Price aggregation belongs here because the product listing
     * requires min_price and max_price.
     */
    protected function baseProductQuery()
    {
        $query = $this->productFilterQuery();

        $query
            ->selectRaw('
                products.*,
                CASE
                    WHEN products.price IS NULL THEN MIN(p2.price)
                    WHEN MIN(p2.price) IS NULL THEN products.price
                    ELSE LEAST(products.price, MIN(p2.price))
                END AS min_price,

                CASE
                    WHEN products.price IS NULL THEN MAX(p2.price)
                    WHEN MAX(p2.price) IS NULL THEN products.price
                    ELSE GREATEST(products.price, MAX(p2.price))
                END AS max_price
            ')->leftJoin(
                'products as p2',
                function ($join) {
                    $join->on('p2.parent_id', '=', 'products.id');
                }
            )->groupBy('products.id');
            // ->selectRaw('
            //     products.*,
            //     COALESCE(
            //         LEAST(
            //             MIN(p2.discounted_price),
            //             MIN(p2.price),
            //             products.discounted_price,
            //             products.price
            //         ),
            //         0
            //     ) AS min_price,
            //     COALESCE(
            //         GREATEST(
            //             MAX(p2.price),
            //             MAX(p2.discounted_price),
            //             products.price
            //         ),
            //         0
            //     ) AS max_price
            // ')
            // ->leftJoin(
            //     'products as p2',
            //     'p2.parent_id',
            //     '=',
            //     'products.id'
            // );

        if (isset($this->category)) {
            $query->groupBy(
                'category_product.product_id',
                'category_product.category_id',
                'products.id'
            );
        } else {
            $query->groupBy('products.id');
        }

        return $query;
    }

    protected function getProducts(
        array $with = [],
        ?string $paginator = LengthAwarePaginator::class,
        ...$params
    ): LengthAwarePaginator|CursorPaginator|Paginator {
        /**
         * @var Builder $query
         */
        $query = $this->baseProductQuery();

        if (isset($this->orderBy)) {
            switch ($this->orderBy) {
                case 'alpha-asc':
                    $query->orderBy('title', 'asc');
                    break;

                case 'alpha-desc':
                    $query->orderBy('title', 'desc');
                    break;

                case 'date-asc':
                    $query->orderBy('updated_at', 'asc');
                    break;

                case 'date-desc':
                    $query->orderBy('updated_at', 'desc');
                    break;

                case 'price-asc':
                    $query->orderBy('min_price', 'asc');
                    break;

                case 'price-desc':
                    $query->orderBy('max_price', 'desc');
                    break;

                default:
                    break;
            }
        }

        if (!empty($with)) {
            $query->with($with);
        }

        $perPage = $this->perPage ?? 8;

        switch ($paginator) {
            case Paginator::class:
                return $query->simplePaginate(
                    $perPage,
                    page: $params['page']
                );

            case LengthAwarePaginator::class:
                return $query->paginate(
                    perPage: $perPage
                );

            default:
                throw new Exception('Invalid Paginator');
        }
    }

    protected function buildCategoryTree($categories, $parentId = null)
    {
        return $categories
            ->where('parent_id', $parentId)
            ->map(function ($cat) use ($categories) {
                $children = $this->buildCategoryTree(
                    $categories,
                    $cat->id
                );

                $cat->children = $children;

                if ($children->isNotEmpty()) {
                    $cat->products_count += $children->sum('products_count');
                }

                return $cat;
            })
            ->values();
    }

    protected function getMetaData()
    {
        $comma = '، ';

        $orderList = [
            'featured' => __('Featured'),
            'alpha-asc' => __('Alphabetically') . $comma . __('A-Z'),
            'alpha-desc' => __('Alphabetically') . $comma . __('Z-A'),
            'price-asc' => __('Price') . $comma . __('low to high'),
            'price-desc' => __('Price') . $comma . __('high to low'),
            'date-asc' => __('Date') . $comma . __('old to new'),
            'date-desc' => __('Date') . $comma . __('new to old'),
        ];

        /*
         * IMPORTANT:
         *
         * This is NOT paginated.
         *
         * It represents every product matching the current filters,
         * which is what metadata/counts need.
         */
        $filteredProducts = $this->filteredProductIdsQuery();

        /*
         * Feature-variable counts.
         *
         * We join the lightweight filtered-product subquery instead
         * of baseProductQuery(), avoiding the expensive price
         * aggregation and p2 join.
         */
        $variableCounts = DB::table('product_variables as pv')
            ->join(
                'products as p',
                'p.id',
                '=',
                'pv.product_id'
            )
            ->joinSub(
                $filteredProducts,
                'filtered_products',
                function ($join) {
                    $join->on(
                        DB::raw('COALESCE(p.parent_id, p.id)'),
                        '=',
                        'filtered_products.id'
                    );
                }
            )
            ->select(
                'pv.feature_variable_id',
                DB::raw(
                    'COUNT(DISTINCT COALESCE(p.parent_id, p.id)) AS product_count'
                )
            )
            ->groupBy('pv.feature_variable_id')
            ->pluck(
                'product_count',
                'pv.feature_variable_id'
            );

        /*
         * Category counts.
         *
         * Again, only the filtered product IDs are used.
         */
        $categories = Category::query()
            ->join(
                'category_product as cp',
                'cp.category_id',
                '=',
                'categories.id'
            )
            ->join(
                'products as p',
                'p.id',
                '=',
                'cp.product_id'
            )
            ->joinSub(
                $filteredProducts,
                'filtered_products',
                function ($join) {
                    $join->on(
                        DB::raw('COALESCE(p.parent_id, p.id)'),
                        '=',
                        'filtered_products.id'
                    );
                }
            )
            ->select(
                'categories.id',
                'categories.name',
                'categories.parent_id',
                DB::raw(
                    'COUNT(DISTINCT filtered_products.id) AS results_count'
                )
            )
            ->groupBy(
                'categories.id',
                'categories.name',
                'categories.parent_id'
            )
            ->get();

        /*
         * variableCounts already tells us which feature variables
         * exist in the filtered product set.
         *
         * Therefore there is no need for another product_variables
         * query here.
         */
        $availableOptionIds = $variableCounts->keys();

        $features = Feature::query()
            ->where('can_be_filtered', true)
            ->with([
                'variables' => function ($q) use ($availableOptionIds) {
                    $q->whereIn(
                        $q->qualifyColumn('id'),
                        $availableOptionIds
                    );
                },
            ])
            ->get();

        $categories = $this->buildCategoryTree($categories);

        return compact(
            'orderList',
            'features',
            'variableCounts',
            'categories'
        );
    }
}
