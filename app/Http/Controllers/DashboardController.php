<?php
namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
  /**
   * Build lightweight product query for storefront listing cards (1 variant + 1 primary image).
   */
  private function card_product_query(): Builder
  {
    return Product::select([
      'id_product', 'name', 'slug',
      'is_featured', 'category_id', 'brand_id',
      'store_id', 'created_at',
    ])->where('is_active', true)
      ->whereHas('variants')
      ->with(['category:id_category,name,slug', 'variants' => function ($query) {
        $query->select(['id_product_variant', 'product_id', 'name', 'price', 'stock'])
          ->orderBy('price', 'asc')->limit(1)->with([
          'images' => function ($image_query) {
            $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
              ->orderBy('is_primary', 'desc')->limit(1);
          }]);
      }]);
  }

  /**
   * Display storefront homepage.
   */
  public function home()
  {
    $categories = Category::select(['id_category', 'name', 'slug'])->withCount('products')->get();

    $featured_products = $this->card_product_query()->where('is_featured', 1)->orderBy('created_at', 'desc')->limit(12)->get();

    $newest_products = $this->card_product_query()->orderBy('created_at', 'desc')->limit(12)->get();

    $brands = Brand::select(['id_brand', 'name', 'slug', 'image_path'])->orderBy('name', 'asc')->limit(20)->get();

    return Inertia('index', compact('categories', 'featured_products', 'newest_products', 'brands'));
  }

  /**
   * Display product catalog with indexed filters, sorting, and infinite scroll.
   */
  public function products(Request $request)
  {
    $query = $this->card_product_query();

    if ($request->filled('search')) {
      $search_term = trim((string) $request->search);
      $query->where(function ($sub_query) use ($search_term) {
        $sub_query->where('name', 'like', "%{$search_term}%")
          ->orWhere('slug', 'like', "%{$search_term}%")
          ->orWhereHas('variants', function ($variant_query) use ($search_term) {
            $variant_query->where('name', 'like', "%{$search_term}%")
              ->orWhere('slug', 'like', "%{$search_term}%");
          });
      });
    }

    if ($request->filled('category')) {
      $category_id = Category::where('slug', $request->category)->value('id_category');
      if ($category_id) {
        $query->where('category_id', $category_id);
      } else {
        $query->whereRaw('1 = 0');
      }
    }

    if ($request->filled('brand')) {
      $brand_id = Brand::where('slug', $request->brand)->value('id_brand');
      if ($brand_id) {
        $query->where('brand_id', $brand_id);
      } else {
        $query->whereRaw('1 = 0');
      }
    }

    // Sorting
    if ($request->sorting === 'oldest') {
      $query->orderBy('created_at', 'asc');
    } elseif ($request->sorting === 'price-asc') {
      $query->withMin('variants', 'price')->orderBy('variants_min_price', 'asc');
    } elseif ($request->sorting === 'price-desc') {
      $query->withMax('variants', 'price')->orderBy('variants_max_price', 'desc');
    } elseif ($request->sorting === 'name-asc') {
      $query->orderBy('name', 'asc');
    } elseif ($request->sorting === 'name-desc') {
      $query->orderBy('name', 'desc');
    } else {
      $query->orderBy('created_at', 'desc');
    }

    return Inertia::render('Products/index', [
      'categories' => fn() => Category::select(['id_category', 'name', 'slug'])->withCount('products')->get(),
      'brands'     => fn()     => Brand::select(['id_brand', 'name', 'slug'])->orderBy('name', 'asc')->get(),
      'products'   => Inertia::scroll(fn() => $query->paginate(24)),
    ]);
  }

  /**
   * Display product detail page with all variants and lightweight related product cards.
   */
  public function show(Product $product)
  {
    $product->load(['category:id_category,name,slug', 'brand:id_brand,name,slug', 'store:id_store,name', 'variants' => function ($query) {
      $query->select(['id_product_variant', 'product_id', 'name', 'slug', 'sku', 'price', 'stock', 'color', 'size', 'is_variant_active',
      ])->orderBy('price', 'asc')->with(['images' => function ($image_query) {
        $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
          ->orderBy('is_primary', 'desc');
      }]);
    }]);

    $related_products = $this->card_product_query()->where('category_id', $product->category_id)
      ->where('id_product', '!=', $product->id_product)->orderBy('created_at', 'desc')->limit(8)->get();

    return Inertia('Products/slug', compact('product', 'related_products'));
  }
}
