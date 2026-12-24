<?php
namespace App\Http\Controllers;

use App\Helpers\DiscountHelper;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
  /**
   * Display storefront homepage.
   */
  public function home()
  {
    $categories = Cache::remember('storefront.categories_with_count', 300, function () {
      $product_counts = Product::query()
        ->selectRaw('category_id, COUNT(*) as products_count')
        ->where('is_active', true)
        ->groupBy('category_id')
        ->pluck('products_count', 'category_id');

      return Category::select(['id_category', 'name', 'slug'])
        ->get()
        ->map(function ($category) use ($product_counts) {
          return [
            'id_category'    => $category->id_category,
            'name'           => $category->name,
            'slug'           => $category->slug,
            'products_count' => (int) ($product_counts[$category->id_category] ?? 0),
          ];
        })
        ->sortByDesc('products_count')
        ->take(50)
        ->values()
        ->all();
    });

    $featured_products = Cache::remember('storefront.home_featured.v2', 300, function () {
      $now          = now();
      $limit        = 12;
      $selected_ids = [];
      $scan_offset  = 0;
      $batch_size   = max(36, $limit * 3);

      while (count($selected_ids) < $limit) {
        $candidate_ids = Product::query()
          ->select('id_product')
          ->where('is_active', true)
          ->where('is_featured', true)
          ->orderBy('created_at', 'desc')
          ->orderBy('id_product', 'desc')
          ->skip($scan_offset)
          ->take($batch_size)
          ->pluck('id_product')
          ->all();

        if (empty($candidate_ids)) {
          break;
        }

        $active_variant_product_ids = ProductVariant::query()
          ->whereIn('product_id', $candidate_ids)
          ->where('is_variant_active', true)
          ->distinct()
          ->pluck('product_id')
          ->all();

        foreach ($candidate_ids as $product_id) {
          if (in_array($product_id, $active_variant_product_ids, true)) {
            $selected_ids[] = $product_id;

            if (count($selected_ids) >= $limit) {
              break;
            }
          }
        }

        $scan_offset += count($candidate_ids);
        if (count($candidate_ids) < $batch_size) {
          break;
        }
      }

      if (empty($selected_ids)) {
        return [];
      }

      $products_by_id = Product::select([
        'id_product', 'name', 'slug',
        'is_featured', 'category_id', 'brand_id',
        'store_id', 'created_at',
      ])
        ->whereIn('id_product', $selected_ids)
        ->with([
          'category:id_category,name,slug',
          'variants' => function ($query) use ($now) {
            $query->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
              ->where('is_variant_active', true)
              ->orderBy('price', 'asc')
              ->with([
                'images' => function ($image_query) {
                  $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                    ->where('is_primary', true)
                    ->limit(1);
                },
                'discount_product_variants:id_discount_product_variant,product_variant_id,product_discount_id',
                'discount_product_variants.product_discount' => function ($discount_query) use ($now) {
                  $discount_query->select([
                    'id_product_discount', 'store_id', 'name',
                    'discount_type', 'discount_value', 'is_active',
                    'start_date', 'end_date', 'deleted_at',
                  ])
                    ->where('is_active', true)
                    ->where('start_date', '<=', $now)
                    ->where('end_date', '>=', $now);
                },
              ]);
          },
        ])
        ->get()
        ->keyBy('id_product');

      $ordered_products = [];
      foreach ($selected_ids as $product_id) {
        if (! $products_by_id->has($product_id)) {
          continue;
        }

        $product      = $products_by_id->get($product_id);
        $best_variant = null;

        // Evaluasi diskon aktif langsung saat menyusun data produk
        foreach ($product->variants as $variant) {
          $variant->setRelation('product', $product);
          $pricing = DiscountHelper::resolve_variant_discount($variant, $now);
          $variant->setAttribute('base_price', $pricing['base_price']);
          $variant->setAttribute('discount_amount', $pricing['discount_amount']);
          $variant->setAttribute('final_price', $pricing['final_price']);
          $variant->setAttribute('active_discount', $pricing['active_discount']);
          $variant->unsetRelation('product');
          $variant->unsetRelation('discount_product_variants');

          if ($best_variant === null) {
            $best_variant = $variant;
            continue;
          }

          $cand_has_discount = $pricing['discount_amount'] > 0;
          $best_has_discount = ($best_variant->getAttribute('discount_amount') ?? 0) > 0;

          if ($cand_has_discount && ! $best_has_discount) {
            $best_variant = $variant;
          } elseif ($cand_has_discount === $best_has_discount) {
            $best_final = (float) $best_variant->getAttribute('final_price');
            $best_disc  = (float) $best_variant->getAttribute('discount_amount');

            if (
              $pricing['final_price'] < $best_final
              || ($pricing['final_price'] === $best_final && $pricing['discount_amount'] > $best_disc)
            ) {
              $best_variant = $variant;
            }
          }
        }

        $product->setRelation('variants', $best_variant ? collect([$best_variant]) : collect());
        $ordered_products[] = $product->toArray();
      }

      return $ordered_products;
    });

    $newest_products = Cache::remember('storefront.home_newest.v2', 300, function () {
      $now          = now();
      $limit        = 12;
      $selected_ids = [];
      $scan_offset  = 0;
      $batch_size   = max(36, $limit * 3);

      while (count($selected_ids) < $limit) {
        $candidate_ids = Product::query()
          ->select('id_product')
          ->where('is_active', true)
          ->orderBy('created_at', 'desc')
          ->orderBy('id_product', 'desc')
          ->skip($scan_offset)
          ->take($batch_size)
          ->pluck('id_product')
          ->all();

        if (empty($candidate_ids)) {
          break;
        }

        $active_variant_product_ids = ProductVariant::query()
          ->whereIn('product_id', $candidate_ids)
          ->where('is_variant_active', true)
          ->distinct()
          ->pluck('product_id')
          ->all();

        foreach ($candidate_ids as $product_id) {
          if (in_array($product_id, $active_variant_product_ids, true)) {
            $selected_ids[] = $product_id;

            if (count($selected_ids) >= $limit) {
              break;
            }
          }
        }

        $scan_offset += count($candidate_ids);
        if (count($candidate_ids) < $batch_size) {
          break;
        }
      }

      if (empty($selected_ids)) {
        return [];
      }

      $products_by_id = Product::select([
        'id_product', 'name', 'slug',
        'is_featured', 'category_id', 'brand_id',
        'store_id', 'created_at',
      ])
        ->whereIn('id_product', $selected_ids)
        ->with([
          'category:id_category,name,slug',
          'variants' => function ($query) use ($now) {
            $query->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
              ->where('is_variant_active', true)
              ->orderBy('price', 'asc')
              ->with([
                'images' => function ($image_query) {
                  $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                    ->where('is_primary', true)
                    ->limit(1);
                },
                'discount_product_variants:id_discount_product_variant,product_variant_id,product_discount_id',
                'discount_product_variants.product_discount' => function ($discount_query) use ($now) {
                  $discount_query->select([
                    'id_product_discount', 'store_id', 'name',
                    'discount_type', 'discount_value', 'is_active',
                    'start_date', 'end_date', 'deleted_at',
                  ])
                    ->where('is_active', true)
                    ->where('start_date', '<=', $now)
                    ->where('end_date', '>=', $now);
                },
              ]);
          },
        ])
        ->get()
        ->keyBy('id_product');

      $ordered_products = [];
      foreach ($selected_ids as $product_id) {
        if (! $products_by_id->has($product_id)) {
          continue;
        }

        $product      = $products_by_id->get($product_id);
        $best_variant = null;

        // Evaluasi diskon aktif langsung saat menyusun data produk
        foreach ($product->variants as $variant) {
          $variant->setRelation('product', $product);
          $pricing = DiscountHelper::resolve_variant_discount($variant, $now);
          $variant->setAttribute('base_price', $pricing['base_price']);
          $variant->setAttribute('discount_amount', $pricing['discount_amount']);
          $variant->setAttribute('final_price', $pricing['final_price']);
          $variant->setAttribute('active_discount', $pricing['active_discount']);
          $variant->unsetRelation('product');
          $variant->unsetRelation('discount_product_variants');

          if ($best_variant === null) {
            $best_variant = $variant;
            continue;
          }

          $cand_has_discount = $pricing['discount_amount'] > 0;
          $best_has_discount = ($best_variant->getAttribute('discount_amount') ?? 0) > 0;

          if ($cand_has_discount && ! $best_has_discount) {
            $best_variant = $variant;
          } elseif ($cand_has_discount === $best_has_discount) {
            $best_final = (float) $best_variant->getAttribute('final_price');
            $best_disc  = (float) $best_variant->getAttribute('discount_amount');

            if (
              $pricing['final_price'] < $best_final
              || ($pricing['final_price'] === $best_final && $pricing['discount_amount'] > $best_disc)
            ) {
              $best_variant = $variant;
            }
          }
        }

        $product->setRelation('variants', $best_variant ? collect([$best_variant]) : collect());
        $ordered_products[] = $product->toArray();
      }

      return $ordered_products;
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
    $on_sale      = $request->boolean('on_sale');
    $per_page     = 24;
    $current_page = max(1, (int) $request->input('page', 1));

    $load_products = function () use (
      $request,
      $search_term,
      $category_id,
      $brand_id,
      $empty_result,
      $sorting,
      $on_sale,
      $per_page,
      $current_page
    ) {
      $now = now();

      if ($empty_result) {
        return new Paginator([], $per_page, $current_page, [
          'path'  => $request->url(),
          'query' => $request->query(),
        ]);
      }

      if ($on_sale) {
        // Mulai dari product_discounts aktif agar bebas full-table scan pada 500k produk
        $discounted_query = DB::table('product_discounts as pd')
          ->join('discount_product_variants as dpv', function ($join) {
            $join->on('dpv.product_discount_id', '=', 'pd.id_product_discount')
              ->whereNull('dpv.deleted_at');
          })
          ->join('product_variants as pv', function ($join) {
            $join->on('pv.id_product_variant', '=', 'dpv.product_variant_id')
              ->whereNull('pv.deleted_at')
              ->where('pv.is_variant_active', true);
          })
          ->join('products as p', function ($join) {
            $join->on('p.id_product', '=', 'pv.product_id')
              ->whereNull('p.deleted_at')
              ->where('p.is_active', true);
          })
          ->whereNull('pd.deleted_at')
          ->where('pd.is_active', true)
          ->where('pd.start_date', '<=', $now)
          ->where('pd.end_date', '>=', $now)
          ->where(function ($scope_query) {
            $scope_query->whereNull('pd.store_id')
              ->orWhereColumn('pd.store_id', 'p.store_id');
          });

        if ($category_id) {
          $discounted_query->where('p.category_id', $category_id);
        }

        if ($brand_id) {
          $discounted_query->where('p.brand_id', $brand_id);
        }

        if ($search_term !== '') {
          if ($category_id || $brand_id) {
            $discounted_query->where(function ($sub_query) use ($search_term) {
              $sub_query->where('p.name', 'like', "%{$search_term}%")
                ->orWhere('p.slug', 'like', "%{$search_term}%");
            });
          } elseif (strlen($search_term) >= 3) {
            $discounted_query->whereFullText(['p.name', 'p.slug'], $search_term);
          } else {
            $discounted_query->where(function ($sub_query) use ($search_term) {
              $sub_query->where('p.name', 'like', "{$search_term}%")
                ->orWhere('p.slug', 'like', "{$search_term}%");
            });
          }
        }

        $effective_price_sql = "CASE WHEN pd.discount_type = 'percentage' THEN GREATEST(0, pv.price - (pv.price * LEAST(pd.discount_value, 100) / 100)) ELSE GREATEST(0, pv.price - LEAST(pd.discount_value, pv.price)) END";
        $discounted_query->groupBy('p.id_product');

        if ($sorting === 'price-asc') {
          $discounted_query->selectRaw("p.id_product, MIN({$effective_price_sql}) as sort_price")
            ->orderBy('sort_price', 'asc')
            ->orderBy('p.id_product', 'asc');
        } elseif ($sorting === 'price-desc') {
          $discounted_query->selectRaw("p.id_product, MAX({$effective_price_sql}) as sort_price")
            ->orderBy('sort_price', 'desc')
            ->orderBy('p.id_product', 'desc');
        } elseif ($sorting === 'oldest') {
          $discounted_query->selectRaw('p.id_product, MAX(p.created_at) as sort_created_at')
            ->orderBy('sort_created_at', 'asc')
            ->orderBy('p.id_product', 'asc');
        } elseif ($sorting === 'name-asc') {
          $discounted_query->selectRaw('p.id_product, MAX(p.name) as sort_name')
            ->orderBy('sort_name', 'asc')
            ->orderBy('p.id_product', 'asc');
        } elseif ($sorting === 'name-desc') {
          $discounted_query->selectRaw('p.id_product, MAX(p.name) as sort_name')
            ->orderBy('sort_name', 'desc')
            ->orderBy('p.id_product', 'desc');
        } else {
          $discounted_query->selectRaw('p.id_product, MAX(p.created_at) as sort_created_at')
            ->orderBy('sort_created_at', 'desc')
            ->orderBy('p.id_product', 'desc');
        }

        $page_slice = $discounted_query
          ->skip(($current_page - 1) * $per_page)
          ->take($per_page + 1)
          ->pluck('id_product')
          ->all();

        $has_more        = count($page_slice) > $per_page;
        $page_ids        = array_slice($page_slice, 0, $per_page);
        $price_direction = $sorting === 'price-desc' ? 'desc' : 'asc';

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
            'variants' => function ($variant_rel) use ($price_direction, $now) {
              $variant_rel->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
                ->where('is_variant_active', true)
                ->orderBy('price', $price_direction)
                ->with([
                  'images' => function ($image_query) {
                    $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                      ->where('is_primary', true)
                      ->limit(1);
                  },
                  'discount_product_variants:id_discount_product_variant,product_variant_id,product_discount_id',
                  'discount_product_variants.product_discount' => function ($discount_query) use ($now) {
                    $discount_query->select([
                      'id_product_discount', 'store_id', 'name',
                      'discount_type', 'discount_value', 'is_active',
                      'start_date', 'end_date', 'deleted_at',
                    ])
                      ->where('is_active', true)
                      ->where('start_date', '<=', $now)
                      ->where('end_date', '>=', $now);
                  },
                ]);
            },
          ])->get()->keyBy('id_product');

        $ordered_items = [];
        foreach ($page_ids as $product_id) {
          if (! $products_by_id->has($product_id)) {
            continue;
          }

          $product      = $products_by_id->get($product_id);
          $best_variant = null;

          foreach ($product->variants as $variant) {
            $variant->setRelation('product', $product);
            $pricing = DiscountHelper::resolve_variant_discount($variant, $now);
            $variant->setAttribute('base_price', $pricing['base_price']);
            $variant->setAttribute('discount_amount', $pricing['discount_amount']);
            $variant->setAttribute('final_price', $pricing['final_price']);
            $variant->setAttribute('active_discount', $pricing['active_discount']);
            $variant->unsetRelation('product');
            $variant->unsetRelation('discount_product_variants');

            if ($best_variant === null) {
              $best_variant = $variant;
              continue;
            }

            $cand_has_discount = $pricing['discount_amount'] > 0;
            $best_has_discount = ($best_variant->getAttribute('discount_amount') ?? 0) > 0;

            if ($cand_has_discount && ! $best_has_discount) {
              $best_variant = $variant;
            } elseif ($cand_has_discount === $best_has_discount) {
              $best_final   = (float) $best_variant->getAttribute('final_price');
              $best_disc    = (float) $best_variant->getAttribute('discount_amount');
              $better_price = $price_direction === 'desc'
                ? $pricing['final_price'] > $best_final
                : $pricing['final_price'] < $best_final;

              if ($better_price || ($pricing['final_price'] === $best_final && $pricing['discount_amount'] > $best_disc)) {
                $best_variant = $variant;
              }
            }
          }

          $product->setRelation('variants', $best_variant ? collect([$best_variant]) : collect());
          $ordered_items[] = $product;
        }

        $paginator = new Paginator($ordered_items, $per_page, $current_page, [
          'path'  => $request->url(),
          'query' => $request->query(),
        ]);

        return $paginator->hasMorePagesWhen($has_more);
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
          // Hindari FULLTEXT membajak plan saat filter kategori/brand sudah sempit
          if ($category_id || $brand_id) {
            $variant_query->where(function ($sub_query) use ($search_term) {
              $sub_query->where('products.name', 'like', "%{$search_term}%")
                ->orWhere('products.slug', 'like', "%{$search_term}%");
            });
          } elseif (strlen($search_term) >= 3) {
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
            'variants' => function ($variant_rel) use ($price_direction, $now) {
              $variant_rel->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
                ->where('is_variant_active', true)
                ->orderBy('price', $price_direction)
                ->with([
                  'images' => function ($image_query) {
                    $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                      ->where('is_primary', true)->limit(1);
                  },
                  'discount_product_variants:id_discount_product_variant,product_variant_id,product_discount_id',
                  'discount_product_variants.product_discount' => function ($discount_query) use ($now) {
                    $discount_query->select([
                      'id_product_discount', 'store_id', 'name',
                      'discount_type', 'discount_value', 'is_active',
                      'start_date', 'end_date', 'deleted_at',
                    ])
                      ->where('is_active', true)
                      ->where('start_date', '<=', $now)
                      ->where('end_date', '>=', $now);
                  },
                ]);
            },
          ])->get()->keyBy('id_product');

        $ordered_items = [];
        foreach ($page_ids as $product_id) {
          if (! $products_by_id->has($product_id)) {
            continue;
          }

          $product      = $products_by_id->get($product_id);
          $best_variant = null;

          foreach ($product->variants as $variant) {
            $variant->setRelation('product', $product);
            $pricing = DiscountHelper::resolve_variant_discount($variant, $now);
            $variant->setAttribute('base_price', $pricing['base_price']);
            $variant->setAttribute('discount_amount', $pricing['discount_amount']);
            $variant->setAttribute('final_price', $pricing['final_price']);
            $variant->setAttribute('active_discount', $pricing['active_discount']);
            $variant->unsetRelation('product');
            $variant->unsetRelation('discount_product_variants');

            if ($best_variant === null) {
              $best_variant = $variant;
              continue;
            }

            $cand_has_discount = $pricing['discount_amount'] > 0;
            $best_has_discount = ($best_variant->getAttribute('discount_amount') ?? 0) > 0;

            if ($cand_has_discount && ! $best_has_discount) {
              $best_variant = $variant;
            } elseif ($cand_has_discount === $best_has_discount) {
              $best_final   = (float) $best_variant->getAttribute('final_price');
              $best_disc    = (float) $best_variant->getAttribute('discount_amount');
              $better_price = $price_direction === 'desc'
                ? $pricing['final_price'] > $best_final
                : $pricing['final_price'] < $best_final;

              if ($better_price || ($pricing['final_price'] === $best_final && $pricing['discount_amount'] > $best_disc)) {
                $best_variant = $variant;
              }
            }
          }

          $product->setRelation('variants', $best_variant ? collect([$best_variant]) : collect());
          $ordered_items[] = $product;
        }

        $paginator = new Paginator($ordered_items, $per_page, $current_page, [
          'path'  => $request->url(),
          'query' => $request->query(),
        ]);

        return $paginator->hasMorePagesWhen($has_more);
      }

      $needed_count    = ($current_page * $per_page) + 1;
      $candidate_query = Product::query()
        ->select('id_product')
        ->where('is_active', true);

      if ($category_id) {
        $candidate_query->where('category_id', $category_id);
      }

      if ($brand_id) {
        $candidate_query->where('brand_id', $brand_id);
      }

      if ($search_term !== '') {
        // Hindari FULLTEXT membajak index kategori/brand saat filter selektif aktif
        if ($category_id || $brand_id) {
          $candidate_query->where(function ($sub_query) use ($search_term) {
            $sub_query->where('name', 'like', "%{$search_term}%")
              ->orWhere('slug', 'like', "%{$search_term}%");
          });
        } elseif (strlen($search_term) >= 3) {
          $candidate_query->whereFullText(['name', 'slug'], $search_term);
        } else {
          $candidate_query->where(function ($sub_query) use ($search_term) {
            $sub_query->where('name', 'like', "{$search_term}%")
              ->orWhere('slug', 'like', "{$search_term}%");
          });
        }
      }

      // Ikuti urutan trailing PK pada index agar urutan batch stabil saat nilai sort sama
      if ($sorting === 'oldest') {
        $candidate_query->orderBy('created_at', 'asc')->orderBy('id_product', 'asc');
      } elseif ($sorting === 'name-asc') {
        $candidate_query->orderBy('name', 'asc')->orderBy('id_product', 'asc');
      } elseif ($sorting === 'name-desc') {
        $candidate_query->orderBy('name', 'desc')->orderBy('id_product', 'desc');
      } else {
        $candidate_query->orderBy('created_at', 'desc')->orderBy('id_product', 'desc');
      }

      $selected_ids = [];
      $scan_offset  = 0;
      $scan_batch   = max(72, $needed_count * 2);

      while (count($selected_ids) < $needed_count) {
        $candidate_ids = (clone $candidate_query)
          ->skip($scan_offset)
          ->take($scan_batch)
          ->pluck('id_product')
          ->all();

        if (empty($candidate_ids)) {
          break;
        }

        $active_variant_product_ids = ProductVariant::query()
          ->whereIn('product_id', $candidate_ids)
          ->where('is_variant_active', true)
          ->distinct()
          ->pluck('product_id')
          ->all();

        foreach ($candidate_ids as $product_id) {
          if (in_array($product_id, $active_variant_product_ids, true)) {
            $selected_ids[] = $product_id;

            if (count($selected_ids) >= $needed_count) {
              break;
            }
          }
        }

        $scan_offset += count($candidate_ids);
        if (count($candidate_ids) < $scan_batch) {
          break;
        }
      }

      $page_slice = array_slice($selected_ids, ($current_page - 1) * $per_page, $per_page + 1);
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
          'variants' => function ($variant_query) use ($now) {
            $variant_query->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
              ->where('is_variant_active', true)
              ->orderBy('price', 'asc')
              ->with([
                'images' => function ($image_query) {
                  $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                    ->where('is_primary', true)
                    ->limit(1);
                },
                'discount_product_variants:id_discount_product_variant,product_variant_id,product_discount_id',
                'discount_product_variants.product_discount' => function ($discount_query) use ($now) {
                  $discount_query->select([
                    'id_product_discount', 'store_id', 'name',
                    'discount_type', 'discount_value', 'is_active',
                    'start_date', 'end_date', 'deleted_at',
                  ])
                    ->where('is_active', true)
                    ->where('start_date', '<=', $now)
                    ->where('end_date', '>=', $now);
                },
              ]);
          },
        ])
        ->get()
        ->keyBy('id_product');

      $ordered_items = [];
      foreach ($page_ids as $product_id) {
        if (! $products_by_id->has($product_id)) {
          continue;
        }

        $product      = $products_by_id->get($product_id);
        $best_variant = null;

        foreach ($product->variants as $variant) {
          $variant->setRelation('product', $product);
          $pricing = DiscountHelper::resolve_variant_discount($variant, $now);
          $variant->setAttribute('base_price', $pricing['base_price']);
          $variant->setAttribute('discount_amount', $pricing['discount_amount']);
          $variant->setAttribute('final_price', $pricing['final_price']);
          $variant->setAttribute('active_discount', $pricing['active_discount']);
          $variant->unsetRelation('product');
          $variant->unsetRelation('discount_product_variants');

          if ($best_variant === null) {
            $best_variant = $variant;
            continue;
          }

          $cand_has_discount = $pricing['discount_amount'] > 0;
          $best_has_discount = ($best_variant->getAttribute('discount_amount') ?? 0) > 0;

          if ($cand_has_discount && ! $best_has_discount) {
            $best_variant = $variant;
          } elseif ($cand_has_discount === $best_has_discount) {
            $best_final = (float) $best_variant->getAttribute('final_price');
            $best_disc  = (float) $best_variant->getAttribute('discount_amount');

            if (
              $pricing['final_price'] < $best_final
              || ($pricing['final_price'] === $best_final && $pricing['discount_amount'] > $best_disc)
            ) {
              $best_variant = $variant;
            }
          }
        }

        $product->setRelation('variants', $best_variant ? collect([$best_variant]) : collect());
        $ordered_items[] = $product;
      }

      $paginator = new Paginator($ordered_items, $per_page, $current_page, [
        'path'  => $request->url(),
        'query' => $request->query(),
      ]);

      return $paginator->hasMorePagesWhen($has_more);
    };

    return Inertia::render('Products/index', [
      'categories' => function () use ($category_id) {
        $categories = Cache::remember('storefront.categories_with_count', 300, function () {
          $product_counts = Product::query()
            ->selectRaw('category_id, COUNT(*) as products_count')
            ->where('is_active', true)
            ->groupBy('category_id')
            ->pluck('products_count', 'category_id');

          return Category::select(['id_category', 'name', 'slug'])
            ->get()
            ->map(function ($category) use ($product_counts) {
              return [
                'id_category'    => $category->id_category,
                'name'           => $category->name,
                'slug'           => $category->slug,
                'products_count' => (int) ($product_counts[$category->id_category] ?? 0),
              ];
            })
            ->sortByDesc('products_count')
            ->take(50)
            ->values()
            ->all();
        });

        // Sertakan kategori aktif bila berada di luar top 50 agar highlight tetap tampil
        if ($category_id && ! in_array($category_id, array_column($categories, 'id_category'), true)) {
          $active_category = Category::select(['id_category', 'name', 'slug'])
            ->where('id_category', $category_id)
            ->first();

          if ($active_category) {
            $active_count = Product::query()
              ->where('category_id', $category_id)
              ->where('is_active', true)
              ->count();

            $categories[] = [
              'id_category'    => $active_category->id_category,
              'name'           => $active_category->name,
              'slug'           => $active_category->slug,
              'products_count' => (int) $active_count,
            ];
          }
        }

        return $categories;
      },
      'brands'     => function () use ($brand_id) {
        $brands = Cache::remember('storefront.all_brands', 300, function () {
          return Brand::select(['id_brand', 'name', 'slug'])
            ->orderBy('name', 'asc')
            ->limit(50)
            ->get()
            ->toArray();
        });

        // Sertakan brand aktif bila berada di luar top 50 agar highlight tetap tampil
        if ($brand_id && ! in_array($brand_id, array_column($brands, 'id_brand'), true)) {
          $active_brand = Brand::select(['id_brand', 'name', 'slug'])
            ->where('id_brand', $brand_id)
            ->first();

          if ($active_brand) {
            $brands[] = $active_brand->toArray();
          }
        }

        return $brands;
      },
      'products'   => Inertia::scroll($load_products),
      'filters'    => [
        'search'   => $search_term,
        'category' => (string) ($request->category ?? ''),
        'brand'    => (string) ($request->brand ?? ''),
        'sorting'  => $sorting,
        'on_sale'  => $on_sale,
      ],
    ]);
  }

  /**
   * Display product detail page with all variants and lightweight related product cards.
   */
  public function show(Product $product)
  {
    $now = now();

    $product->load([
      'category:id_category,name,slug',
      'brand:id_brand,name,slug',
      'store:id_store,name',
      'variants' => function ($query) use ($now) {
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
            'discount_product_variants:id_discount_product_variant,product_variant_id,product_discount_id',
            'discount_product_variants.product_discount' => function ($discount_query) use ($now) {
              $discount_query->select([
                'id_product_discount', 'store_id', 'name',
                'discount_type', 'discount_value', 'is_active',
                'start_date', 'end_date', 'deleted_at',
              ])
                ->where('is_active', true)
                ->where('start_date', '<=', $now)
                ->where('end_date', '>=', $now);
            },
          ]);
      },
    ]);

    // Hitung diskon aktif pada tiap varian & urutkan varian berdiskon di awal agar selaras dengan kartu
    foreach ($product->variants as $variant) {
      $variant->setRelation('product', $product);
      $pricing = DiscountHelper::resolve_variant_discount($variant, $now);
      $variant->setAttribute('base_price', $pricing['base_price']);
      $variant->setAttribute('discount_amount', $pricing['discount_amount']);
      $variant->setAttribute('final_price', $pricing['final_price']);
      $variant->setAttribute('active_discount', $pricing['active_discount']);
      $variant->unsetRelation('product');
      $variant->unsetRelation('discount_product_variants');
    }

    $sorted_variants = $product->variants->sort(function ($first, $second) {
      $first_has_disc  = ($first->getAttribute('discount_amount') ?? 0) > 0;
      $second_has_disc = ($second->getAttribute('discount_amount') ?? 0) > 0;

      if ($first_has_disc !== $second_has_disc) {
        return $first_has_disc ? -1 : 1;
      }

      $price_cmp = (float) $first->getAttribute('final_price') <=> (float) $second->getAttribute('final_price');
      if ($price_cmp !== 0) {
        return $price_cmp;
      }

      return (float) $second->getAttribute('discount_amount') <=> (float) $first->getAttribute('discount_amount');
    })->values();

    $product->setRelation('variants', $sorted_variants);

    // Two-phase lookup memanfaatkan products_category_index tanpa whereHas semijoin
    $related_limit        = 8;
    $related_selected_ids = [];
    $related_offset       = 0;
    $related_batch        = 24;

    while (count($related_selected_ids) < $related_limit) {
      $related_candidate_ids = Product::query()
        ->select('id_product')
        ->where('category_id', $product->category_id)
        ->where('is_active', true)
        ->where('id_product', '!=', $product->id_product)
        ->orderBy('created_at', 'desc')
        ->orderBy('id_product', 'desc')
        ->skip($related_offset)
        ->take($related_batch)
        ->pluck('id_product')
        ->all();

      if (empty($related_candidate_ids)) {
        break;
      }

      $related_active_variant_ids = ProductVariant::query()
        ->whereIn('product_id', $related_candidate_ids)
        ->where('is_variant_active', true)
        ->distinct()
        ->pluck('product_id')
        ->all();

      foreach ($related_candidate_ids as $candidate_id) {
        if (in_array($candidate_id, $related_active_variant_ids, true)) {
          $related_selected_ids[] = $candidate_id;

          if (count($related_selected_ids) >= $related_limit) {
            break;
          }
        }
      }

      $related_offset += count($related_candidate_ids);
      if (count($related_candidate_ids) < $related_batch) {
        break;
      }
    }

    $related_products_by_id = empty($related_selected_ids)
      ? collect()
      : Product::select([
      'id_product', 'name', 'slug',
      'is_featured', 'category_id', 'brand_id',
      'store_id', 'created_at',
    ])
      ->whereIn('id_product', $related_selected_ids)
      ->with([
        'category:id_category,name,slug',
        'variants' => function ($query) use ($now) {
          $query->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
            ->where('is_variant_active', true)
            ->orderBy('price', 'asc')
            ->with([
              'images' => function ($image_query) {
                $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
                  ->where('is_primary', true)
                  ->limit(1);
              },
              'discount_product_variants:id_discount_product_variant,product_variant_id,product_discount_id',
              'discount_product_variants.product_discount' => function ($discount_query) use ($now) {
                $discount_query->select([
                  'id_product_discount', 'store_id', 'name',
                  'discount_type', 'discount_value', 'is_active',
                  'start_date', 'end_date', 'deleted_at',
                ])
                  ->where('is_active', true)
                  ->where('start_date', '<=', $now)
                  ->where('end_date', '>=', $now);
              },
            ]);
        },
      ])
      ->get()
      ->keyBy('id_product');

    $related_products = collect();
    foreach ($related_selected_ids as $related_id) {
      if (! $related_products_by_id->has($related_id)) {
        continue;
      }

      $related_product = $related_products_by_id->get($related_id);
      $best_variant    = null;

      foreach ($related_product->variants as $variant) {
        $variant->setRelation('product', $related_product);
        $pricing = DiscountHelper::resolve_variant_discount($variant, $now);
        $variant->setAttribute('base_price', $pricing['base_price']);
        $variant->setAttribute('discount_amount', $pricing['discount_amount']);
        $variant->setAttribute('final_price', $pricing['final_price']);
        $variant->setAttribute('active_discount', $pricing['active_discount']);
        $variant->unsetRelation('product');
        $variant->unsetRelation('discount_product_variants');

        if ($best_variant === null) {
          $best_variant = $variant;
          continue;
        }

        $cand_has_discount = $pricing['discount_amount'] > 0;
        $best_has_discount = ($best_variant->getAttribute('discount_amount') ?? 0) > 0;

        if ($cand_has_discount && ! $best_has_discount) {
          $best_variant = $variant;
        } elseif ($cand_has_discount === $best_has_discount) {
          $best_final = (float) $best_variant->getAttribute('final_price');
          $best_disc  = (float) $best_variant->getAttribute('discount_amount');

          if (
            $pricing['final_price'] < $best_final
            || ($pricing['final_price'] === $best_final && $pricing['discount_amount'] > $best_disc)
          ) {
            $best_variant = $variant;
          }
        }
      }

      $related_product->setRelation('variants', $best_variant ? collect([$best_variant]) : collect());
      $related_products->push($related_product);
    }

    return Inertia('Products/slug', compact('product', 'related_products'));
  }
}
