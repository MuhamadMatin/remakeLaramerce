<?php
namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;

class DashboardController extends Controller
{
  /**
   * Display storefront homepage.
   */
  public function home()
  {
    $categories = Cache::remember('storefront.categories_with_count', 300, function () {
      return Category::select(['id_category', 'name', 'slug'])
        ->withCount('products')->get()->toArray();
    });

    $featured_products = Cache::remember('storefront.home_featured', 300, function () {
      return Product::select([
        'id_product', 'name', 'slug',
        'is_featured', 'category_id', 'brand_id',
        'store_id', 'created_at',
      ])->where('is_active', true)->where('is_featured', true)
        ->whereHas('variants', function ($query) {
          $query->where('is_variant_active', true);
        })
        ->with([
          'category:id_category,name,slug',
          'variants' => function ($query) {
            $query->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
              ->where('is_variant_active', true)
              ->orderBy('price', 'asc')->limit(1)
              ->with([
                'images' => function ($image_query) {
                  $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                    ->where('is_primary', true)->limit(1);
                },
              ]);
          },
        ])->orderBy('created_at', 'desc')->limit(12)->get()->toArray();
    });

    $newest_products = Cache::remember('storefront.home_newest', 300, function () {
      return Product::select([
        'id_product', 'name', 'slug',
        'is_featured', 'category_id', 'brand_id',
        'store_id', 'created_at',
      ])->where('is_active', true)
        ->whereHas('variants', function ($query) {
          $query->where('is_variant_active', true);
        })
        ->with([
          'category:id_category,name,slug',
          'variants' => function ($query) {
            $query->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
              ->where('is_variant_active', true)
              ->orderBy('price', 'asc')
              ->limit(1)
              ->with([
                'images' => function ($image_query) {
                  $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                    ->where('is_primary', true)->limit(1);
                },
              ]);
          },
        ])->orderBy('created_at', 'desc')->limit(12)->get()->toArray();
    });

    $brands = Cache::remember('storefront.home_brands', 300, function () {
      return Brand::select(['id_brand', 'name', 'slug', 'image_path'])->orderBy('name', 'asc')
        ->limit(20)->get()->toArray();
    });

    return Inertia('index', compact('categories', 'featured_products', 'newest_products', 'brands'));
  }

  /**
   * Display product catalog with indexed filters, price index sorting, and infinite scroll.
   */
  public function products(Request $request)
  {
    $search_term  = $request->filled('search') ? trim($request->search) : '';
    $category_id  = null;
    $brand_id     = null;
    $empty_result = false;

    if ($request->filled('category')) {
      $category_id = Category::where('slug', $request->category)->value('id_category');
      if (! $category_id) {
        $empty_result = true;
      }
    }

    if ($request->filled('brand')) {
      $brand_id = Brand::where('slug', $request->brand)->value('id_brand');
      if (! $brand_id) {
        $empty_result = true;
      }
    }

    $sorting      = $request->sorting ?? 'newest';
    $per_page     = 24;
    $current_page = max(1, (int) $request->input('page', 1));

    $load_products = function () use (
      $request,
      $search_term,
      $category_id,
      $brand_id,
      $empty_result,
      $sorting,
      $per_page,
      $current_page
    ) {
      if ($empty_result) {
        return new Paginator([], $per_page, $current_page, [
          'path'  => $request->url(),
          'query' => $request->query(),
        ]);
      }

      if ($sorting === 'price-asc' || $sorting === 'price-desc') {
        $price_direction = $sorting === 'price-asc' ? 'asc' : 'desc';
        $needed_count    = ($current_page * $per_page) + 1;

        $variant_query = ProductVariant::query()
          ->select('product_variants.product_id')
          ->join('products', 'products.id_product', '=', 'product_variants.product_id')
          ->where('product_variants.is_variant_active', true)
          ->whereNull('products.deleted_at')
          ->where('products.is_active', true);

        if ($category_id) {
          $variant_query->where('products.category_id', $category_id);
        }

        if ($brand_id) {
          $variant_query->where('products.brand_id', $brand_id);
        }

        if ($search_term !== '') {
          if (strlen($search_term) >= 3) {
            $variant_query->whereFullText(['products.name', 'products.slug'], $search_term);
          } else {
            $variant_query->where(function ($sub_query) use ($search_term) {
              $sub_query->where('products.name', 'like', "{$search_term}%")
                ->orWhere('products.slug', 'like', "{$search_term}%");
            });
          }
        }

        $ordered_product_ids = [];
        $seen_ids            = [];
        $scan_offset         = 0;
        $scan_batch          = max(200, $needed_count * 4);

        while (count($ordered_product_ids) < $needed_count) {
          $batch_ids = (clone $variant_query)->orderBy('product_variants.price', $price_direction)
            ->skip($scan_offset)->take($scan_batch)
            ->pluck('product_variants.product_id')->all();

          if (empty($batch_ids)) {
            break;
          }

          foreach ($batch_ids as $product_id) {
            if (! isset($seen_ids[$product_id])) {
              $seen_ids[$product_id] = true;
              $ordered_product_ids[] = $product_id;

              if (count($ordered_product_ids) >= $needed_count) {
                break;
              }
            }
          }

          $scan_offset += count($batch_ids);
          if (count($batch_ids) < $scan_batch) {
            break;
          }
        }

        $page_slice = array_slice($ordered_product_ids, ($current_page - 1) * $per_page, $per_page + 1);
        $has_more   = count($page_slice) > $per_page;
        $page_ids   = array_slice($page_slice, 0, $per_page);

        $products_by_id = empty($page_ids)
          ? collect()
          : Product::select([
          'id_product', 'name', 'slug',
          'is_featured', 'category_id', 'brand_id',
          'store_id', 'created_at',
        ])
          ->whereIn('id_product', $page_ids)
          ->with([
            'category:id_category,name,slug',
            'variants' => function ($variant_rel) use ($price_direction) {
              $variant_rel->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
                ->where('is_variant_active', true)
                ->orderBy('price', $price_direction)->limit(1)
                ->with([
                  'images' => function ($image_query) {
                    $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                      ->where('is_primary', true)->limit(1);
                  },
                ]);
            },
          ])->get()->keyBy('id_product');

        $ordered_items = [];
        foreach ($page_ids as $product_id) {
          if ($products_by_id->has($product_id)) {
            $ordered_items[] = $products_by_id->get($product_id);
          }
        }

        $paginator = new Paginator($ordered_items, $per_page, $current_page, [
          'path'  => $request->url(),
          'query' => $request->query(),
        ]);

        return $paginator->hasMorePagesWhen($has_more);
      }

      $query = Product::select([
        'id_product', 'name', 'slug',
        'is_featured', 'category_id', 'brand_id',
        'store_id', 'created_at',
      ])->where('is_active', true)
        ->whereHas('variants', function ($variant_query) {
          $variant_query->where('is_variant_active', true);
        })
        ->with([
          'category:id_category,name,slug',
          'variants' => function ($variant_query) {
            $variant_query->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
              ->where('is_variant_active', true)
              ->orderBy('price', 'asc')->limit(1)
              ->with([
                'images' => function ($image_query) {
                  $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                    ->where('is_primary', true)->limit(1);
                },
              ]);
          },
        ]);

      if ($search_term !== '') {
        if (strlen($search_term) >= 3) {
          $query->whereFullText(['name', 'slug'], $search_term);
        } else {
          $query->where(function ($sub_query) use ($search_term) {
            $sub_query->where('name', 'like', "{$search_term}%")
              ->orWhere('slug', 'like', "{$search_term}%");
          });
        }
      }

      if ($category_id) {
        $query->where('category_id', $category_id);
      }

      if ($brand_id) {
        $query->where('brand_id', $brand_id);
      }

      if ($sorting === 'oldest') {
        $query->orderBy('created_at', 'asc');
      } elseif ($sorting === 'name-asc') {
        $query->orderBy('name', 'asc');
      } elseif ($sorting === 'name-desc') {
        $query->orderBy('name', 'desc');
      } else {
        $query->orderBy('created_at', 'desc');
      }

      return $query->simplePaginate($per_page);
    };

    return Inertia::render('Products/index', [
      'categories' => fn() => Cache::remember('storefront.categories_with_count', 300, function () {
        return Category::select(['id_category', 'name', 'slug'])
          ->withCount('products')
          ->get()
          ->toArray();
      }),
      'brands'     => fn()     => Cache::remember('storefront.all_brands', 300, function () {
        return Brand::select(['id_brand', 'name', 'slug'])
          ->orderBy('name', 'asc')
          ->get()
          ->toArray();
      }),
      'products'   => Inertia::scroll($load_products),
    ]);
  }

  /**
   * Display product detail page with all variants and lightweight related product cards.
   */
  public function show(Product $product)
  {
    $product->load([
      'category:id_category,name,slug',
      'brand:id_brand,name,slug',
      'store:id_store,name',
      'variants' => function ($query) {
        $query->select([
          'id_product_variant', 'product_id', 'name', 'slug',
          'sku', 'price', 'stock', 'color', 'size', 'is_variant_active',
        ])->where('is_variant_active', true)
          ->orderBy('price', 'asc')
          ->with([
            'images' => function ($image_query) {
              $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                ->orderBy('is_primary', 'desc')
                ->orderBy('created_at', 'asc');
            },
          ]);
      },
    ]);

    $related_products = Product::select([
      'id_product', 'name', 'slug',
      'is_featured', 'category_id', 'brand_id',
      'store_id', 'created_at',
    ])->where('is_active', true)->where('category_id', $product->category_id)
      ->whereHas('variants', function ($variant_query) {
        $variant_query->where('is_variant_active', true);
      })
      ->where('id_product', '!=', $product->id_product)
      ->with([
        'category:id_category,name,slug',
        'variants' => function ($query) {
          $query->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
            ->where('is_variant_active', true)
            ->orderBy('price', 'asc')->limit(1)
            ->with([
              'images' => function ($image_query) {
                $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                  ->where('is_primary', true)->limit(1);
              },
            ]);
        },
      ])->orderBy('created_at', 'desc')->limit(8)->get();

    return Inertia('Products/slug', compact('product', 'related_products'));
  }
}
