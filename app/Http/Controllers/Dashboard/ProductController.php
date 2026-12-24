<?php
namespace App\Http\Controllers\Dashboard;

use App\Helpers\DiscountHelper;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProductController extends Controller
{
  /**
   * Display a listing of products with filters and cached total count.
   */
  public function index(Request $request)
  {
    Gate::authorize('viewAny', Product::class);

    /** @var User $user */
    $user             = Auth::user();
    $is_admin         = $user->hasRole('admin');
    $has_global_scope = $user->hasRole('admin');
    $owned_store_ids  = [];
    if (! $has_global_scope) {
      $owned_store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->all()
        : $user->owners()->pluck('store_id')->all();
    }

    $query = Product::select([
      'products.id_product', 'products.name', 'products.slug',
      'products.is_active', 'products.is_featured', 'products.description',
      'products.brand_id', 'products.category_id', 'products.store_id',
      'products.created_at', 'products.deleted_at', 'products.deleted_by',
    ])->with(['category:id_category,name', 'brand:id_brand,name', 'store:id_store,name']);

    if (! $has_global_scope) {
      $query->whereIn('products.store_id', $owned_store_ids);
    }

    // Deleted records filter
    if ($user->hasPermission('records.view_deleted')) {
      if ($request->deleted_records === 'with') {
        $query->withTrashed();
      } elseif ($request->deleted_records === 'only') {
        $query->onlyTrashed();
      }
    }

    // Search filter
    if ($request->filled('search')) {
      $search_term = trim($request->search);

      if (strlen($search_term) >= 3) {
        $matched_category_ids = Category::whereFullText(['name', 'slug'], $search_term)->pluck('id_category')->all();
        $matched_brand_ids    = Brand::whereFullText(['name', 'slug'], $search_term)->pluck('id_brand')->all();
        $matched_store_ids    = Store::whereFullText('name', $search_term)->limit(200)->pluck('id_store')->all();
      } else {
        $matched_category_ids = Category::where('name', 'like', "{$search_term}%")->pluck('id_category')->all();
        $matched_brand_ids    = Brand::where('name', 'like', "{$search_term}%")->pluck('id_brand')->all();
        $matched_store_ids    = Store::where('name', 'like', "{$search_term}%")->limit(200)->pluck('id_store')->all();
      }

      $query->where(function ($sub_query) use ($search_term, $matched_category_ids, $matched_brand_ids, $matched_store_ids) {
        if (strlen($search_term) >= 3) {
          $sub_query->whereFullText(['products.name', 'products.slug'], $search_term);
        } else {
          $sub_query->where('products.name', 'like', "{$search_term}%")
            ->orWhere('products.slug', 'like', "{$search_term}%");
        }

        if (count($matched_category_ids) > 0) {
          $sub_query->orWhereIn('products.category_id', $matched_category_ids);
        }

        if (count($matched_brand_ids) > 0) {
          $sub_query->orWhereIn('products.brand_id', $matched_brand_ids);
        }

        if (count($matched_store_ids) > 0) {
          $sub_query->orWhereIn('products.store_id', $matched_store_ids);
        }
      });
    }

    // Relation filters
    if ($request->filled('category_id')) {
      $query->where('products.category_id', $request->category_id);
    }

    if ($request->filled('brand_id')) {
      $query->where('products.brand_id', $request->brand_id);
    }

    if ($has_global_scope && $request->filled('store_id')) {
      $query->where('products.store_id', $request->store_id);
    }

    // Boolean filters
    if ($request->filled('is_active')) {
      $query->where('products.is_active', $request->boolean('is_active'));
    }

    if ($request->filled('is_featured')) {
      $query->where('products.is_featured', $request->boolean('is_featured'));
    }

    // Date range filter
    if ($request->filled('date_from')) {
      $query->where('products.created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
    }

    if ($request->filled('date_to')) {
      $query->where('products.created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
    }

    // sorting
    $sort_key       = $request->sort ?? 'created_at';
    $sort_direction = strtolower($request->direction ?? 'desc') === 'asc' ? 'asc' : 'desc';
    $direct_sorts   = ['name', 'slug', 'is_active', 'is_featured', 'created_at', 'deleted_at'];

    if (in_array($sort_key, $direct_sorts, true)) {
      $query->orderBy('products.' . $sort_key, $sort_direction);
    } elseif ($sort_key === 'variants_count') {
      $query->withCount('variants')->orderBy('variants_count', $sort_direction);
    } elseif ($sort_key === 'category') {
      $query->leftJoin('categories', 'categories.id_category', '=', 'products.category_id')
        ->orderBy('categories.name', $sort_direction);
    } elseif ($sort_key === 'brand') {
      $query->leftJoin('brands', 'brands.id_brand', '=', 'products.brand_id')
        ->orderBy('brands.name', $sort_direction);
    } elseif ($sort_key === 'store') {
      $query->leftJoin('stores', 'stores.id_store', '=', 'products.store_id')
        ->orderBy('stores.name', $sort_direction);
    } else {
      $query->orderBy('products.created_at', 'desc');
    }

    $per_page = max(1, min(100, (int) ($request->per_page ?? 10)));

    // Cache total count saat tidak ada filter aktif agar menghindari COUNT(*) 500k baris
    $has_active_filter = $request->filled('search')
    || $request->filled('category_id')
    || $request->filled('brand_id')
    || $request->filled('store_id')
    || $request->filled('is_active')
    || $request->filled('is_featured')
    || $request->filled('date_from')
    || $request->filled('date_to')
    || $request->filled('deleted_records');

    if (! $has_active_filter) {
      $count_cache_key = $has_global_scope
        ? 'dashboard.products_count.admin'
        : 'dashboard.products_count.user.' . $user->id_user;

      $total_products = Cache::remember($count_cache_key, 300, function () use ($has_global_scope, $owned_store_ids) {
        $count_query = Product::query();
        if (! $has_global_scope) {
          $count_query->whereIn('store_id', $owned_store_ids);
        }

        return $count_query->count();
      });

      $current_page = max(1, (int) $request->input('page', 1));
      $items        = $query->skip(($current_page - 1) * $per_page)->take($per_page)->get();
      $products     = new LengthAwarePaginator(
        $items,
        $total_products,
        $per_page,
        $current_page,
        ['path' => $request->url(), 'query' => $request->query()]
      );
    } else {
      $products = $query->paginate($per_page)->withQueryString();
    }

    // Hitung jumlah varian hanya pada baris halaman aktif (10 ID) agar tetap ringan
    if ($sort_key !== 'variants_count') {
      $products->getCollection()->loadCount('variants');
    }

    // Muat varian aktif, foto utama, dan diskon aktif pada produk halaman aktif
    $now = now();
    $products->getCollection()->load([
      'variants' => function ($variant_query) use ($now) {
        $variant_query->select(['id_product_variant', 'product_id', 'price', 'is_variant_active'])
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
    ]);

    foreach ($products->getCollection() as $product_item) {
      $best_discount_summary = null;
      $display_variant       = null;

      foreach ($product_item->variants as $variant) {
        if ($display_variant === null || ($display_variant->images->isEmpty() && $variant->images->isNotEmpty())) {
          $display_variant = $variant;
        }

        $variant->setRelation('product', $product_item);
        $pricing = DiscountHelper::resolve_variant_discount($variant, $now);
        $variant->unsetRelation('product');
        $variant->unsetRelation('discount_product_variants');

        if ($pricing['discount_amount'] > 0 && $pricing['active_discount'] !== null) {
          if (
            $best_discount_summary === null
            || $pricing['discount_amount'] > $best_discount_summary['discount_amount']
          ) {
            $best_discount_summary = [
              'discount_type'   => $pricing['active_discount']['discount_type'],
              'discount_value'  => $pricing['active_discount']['discount_value'],
              'discount_amount' => $pricing['discount_amount'],
            ];
          }
        }
      }

      $product_item->setAttribute('active_discount_summary', $best_discount_summary);
      $product_item->setRelation('variants', $display_variant ? collect([$display_variant]) : collect());
    }

    $default_filters = [
      'search'          => '',
      'sort'            => $request->sort ?? '',
      'direction'       => $request->direction ?? '',
      'per_page'        => $request->per_page ?? '',
      'date_from'       => '',
      'date_to'         => '',
      'deleted_records' => '',
      'category_id'     => '',
      'brand_id'        => '',
      'store_id'        => '',
      'is_active'       => '',
      'is_featured'     => '',
    ];

    // Untuk admin, batasi 100 store awal (+ store yang sedang dipilih) agar payload tetap ringan
    if ($has_global_scope) {
      $stores = Store::select(['id_store', 'name'])->orderBy('name', 'asc')->limit(100)->get();
      if ($request->filled('store_id') && ! $stores->contains('id_store', $request->store_id)) {
        $selected_store = Store::select(['id_store', 'name'])->where('id_store', $request->store_id)->first();
        if ($selected_store) {
          $stores->prepend($selected_store);
        }
      }
    } else {
      $stores = Store::select(['id_store', 'name'])
        ->whereIn('id_store', $owned_store_ids)
        ->orderBy('name', 'asc')
        ->get();
    }

    $categories = Cache::remember('dashboard.categories_list', 300, function () {
      return Category::select(['id_category', 'name'])->orderBy('name', 'asc')->get()->toArray();
    });

    $brands = Cache::remember('dashboard.brands_list', 300, function () {
      return Brand::select(['id_brand', 'name'])->orderBy('name', 'asc')->get()->toArray();
    });

    return Inertia('Dashboard/Products/index', [
      'products'         => $products,
      'filters'          => array_merge($default_filters, $request->only(array_keys($default_filters))),
      'categories'       => $categories,
      'brands'           => $brands,
      'stores'           => $stores,
      'is_admin'         => $is_admin,
      'can_filter_store' => $has_global_scope,
    ]);
  }

  /**
   * Search stores lightly by prefix for dashboard product filter and forms.
   */
  public function search_stores(Request $request)
  {
    /** @var User $user */
    $user    = Auth::user();
    $keyword = trim($request->input('q', '') ?? '');
    $query   = Store::select(['id_store', 'name'])->orderBy('name', 'asc');

    if (! $user->hasRole('admin')) {
      $allowed_store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->all()
        : $user->owners()->pluck('store_id')->all();
      $query->whereIn('id_store', $allowed_store_ids);
    }

    if ($keyword !== '') {
      if (strlen($keyword) >= 3) {
        $query->whereFullText('name', $keyword);
      } else {
        $query->where('name', 'like', "{$keyword}%");
      }
    }

    return response()->json([
      'stores' => $query->limit(30)->get(),
    ]);
  }

  /**
   * Show the form for creating a new product.
   */
  public function create()
  {
    Gate::authorize('create', Product::class);

    /** @var User $user */
    $user     = Auth::user();
    $is_admin = $user->hasRole('admin');

    if ($is_admin) {
      $stores = Store::select(['id_store', 'name'])->orderBy('name', 'asc')->limit(100)->get();
    } else {
      $allowed_store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->all()
        : $user->owners()->pluck('store_id')->all();
      $stores = Store::select(['id_store', 'name'])
        ->whereIn('id_store', $allowed_store_ids)
        ->orderBy('name', 'asc')
        ->get();
    }

    $categories = Cache::remember('dashboard.categories_list', 300, function () {
      return Category::select(['id_category', 'name'])->orderBy('name', 'asc')->get()->toArray();
    });

    $brands = Cache::remember('dashboard.brands_list', 300, function () {
      return Brand::select(['id_brand', 'name'])->orderBy('name', 'asc')->get()->toArray();
    });

    return Inertia('Dashboard/Products/add', [
      'categories' => $categories,
      'brands'     => $brands,
      'stores'     => $stores,
      'is_admin'   => $is_admin,
    ]);
  }

  /**
   * Store a newly created product in storage.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', Product::class);

    /** @var User $user */
    $user             = Auth::user();
    $has_global_scope = $user->hasRole('admin');
    $owned_store_ids  = [];
    if (! $has_global_scope) {
      $owned_store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->all()
        : $user->owners()->pluck('store_id')->all();
    }
    $normalized_slug = Str::slug($request->slug ?? '');

    $payload         = $request->all();
    $payload['slug'] = $normalized_slug;
    if (isset($payload['brand_id']) && $payload['brand_id'] === '') {
      $payload['brand_id'] = null;
    }

    $validate = Validator::make($payload, [
      'name'        => 'required|string|max:255',
      'slug'        => 'required|string|max:255|unique:products,slug',
      'description' => 'nullable|string',
      'category_id' => 'required|string|exists:categories,id_category',
      'brand_id'    => 'nullable|string|exists:brands,id_brand',
      'store_id'    => 'required|string|exists:stores,id_store',
      'is_active'   => 'boolean',
      'is_featured' => 'boolean',
    ]);

    if (! $has_global_scope && $request->filled('store_id') && ! in_array($request->store_id, $owned_store_ids, true)) {
      $validate->after(function ($validator) {
        $validator->errors()->add('store_id', 'Store yang dipilih bukan milik akun Anda.');
      });
    }

    if ($validate->fails()) {
      return redirect()->route('dashboard.products.create')->withErrors($validate)->withInput();
    }

    DB::beginTransaction();
    try {
      $product = Product::create([
        'id_product'  => strtotime(now()) . uniqid(),
        'name'        => $request->name,
        'slug'        => $normalized_slug,
        'is_active'   => $request->boolean('is_active', true),
        'is_featured' => $request->boolean('is_featured', false),
        'description' => $request->description,
        'brand_id'    => $request->filled('brand_id') ? $request->brand_id : null,
        'category_id' => $request->category_id,
        'store_id'    => $request->store_id,
        'created_by'  => Auth::id(),
      ]);

      DB::commit();

      Cache::forget('storefront.categories_with_count');
      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');
      Cache::forget('dashboard.products_count.admin');
      Cache::forget('dashboard.products_count.user.' . $user->id_user);

      if ($request->boolean('create_another')) {
        return redirect()->route('dashboard.products.create')->with('success', 'Product berhasil ditambahkan.');
      }

      if ($request->boolean('manage_variants')) {
        return redirect()->route('dashboard.products.variants.index', $product->slug)
          ->with('success', 'Product berhasil ditambahkan. Silakan kelola variant.');
      }

      return redirect()->route('dashboard.products.index')->with('success', 'Product berhasil ditambahkan.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.products.create')->with('error', 'Gagal menambahkan product.');
    }
  }

  /**
   * Show the form for editing the specified product.
   */
  public function edit(Product $product)
  {
    Gate::authorize('edit', $product);

    /** @var User $user */
    $user     = Auth::user();
    $is_admin = $user->hasRole('admin');
    $product->loadCount('variants');

    if ($is_admin) {
      $stores = Store::select(['id_store', 'name'])->orderBy('name', 'asc')->limit(100)->get();
      if ($product->store_id && ! $stores->contains('id_store', $product->store_id)) {
        $current_store = Store::select(['id_store', 'name'])->where('id_store', $product->store_id)->first();
        if ($current_store) {
          $stores->prepend($current_store);
        }
      }
    } else {
      $allowed_store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->all()
        : $user->owners()->pluck('store_id')->all();
      $stores = Store::select(['id_store', 'name'])
        ->whereIn('id_store', $allowed_store_ids)
        ->orderBy('name', 'asc')
        ->get();
    }

    $categories = Cache::remember('dashboard.categories_list', 300, function () {
      return Category::select(['id_category', 'name'])->orderBy('name', 'asc')->get()->toArray();
    });

    $brands = Cache::remember('dashboard.brands_list', 300, function () {
      return Brand::select(['id_brand', 'name'])->orderBy('name', 'asc')->get()->toArray();
    });

    return Inertia('Dashboard/Products/edit', [
      'product'    => $product,
      'categories' => $categories,
      'brands'     => $brands,
      'stores'     => $stores,
      'is_admin'   => $is_admin,
    ]);
  }

  /**
   * Update the specified product in storage.
   */
  public function update(Request $request, Product $product)
  {
    Gate::authorize('update', $product);

    /** @var User $user */
    $user             = Auth::user();
    $has_global_scope = $user->hasRole('admin');
    $owned_store_ids  = [];
    if (! $has_global_scope) {
      $owned_store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->all()
        : $user->owners()->pluck('store_id')->all();
    }
    $normalized_slug = Str::slug($request->slug ?? '');

    $payload         = $request->all();
    $payload['slug'] = $normalized_slug;
    if (isset($payload['brand_id']) && $payload['brand_id'] === '') {
      $payload['brand_id'] = null;
    }

    $validate = Validator::make($payload, [
      'name'        => 'required|string|max:255',
      'slug'        => 'required|string|max:255|unique:products,slug,' . $product->id_product . ',id_product',
      'description' => 'nullable|string',
      'category_id' => 'required|string|exists:categories,id_category',
      'brand_id'    => 'nullable|string|exists:brands,id_brand',
      'store_id'    => 'required|string|exists:stores,id_store',
      'is_active'   => 'boolean',
      'is_featured' => 'boolean',
    ]);

    if (! $has_global_scope && $request->filled('store_id') && ! in_array($request->store_id, $owned_store_ids, true)) {
      $validate->after(function ($validator) {
        $validator->errors()->add('store_id', 'Store yang dipilih bukan milik akun Anda.');
      });
    }

    if ($validate->fails()) {
      return redirect()->route('dashboard.products.edit', $product->slug)->withErrors($validate)->withInput();
    }

    DB::beginTransaction();
    try {
      $product->update([
        'name'        => $request->name,
        'slug'        => $normalized_slug,
        'is_active'   => $request->boolean('is_active', true),
        'is_featured' => $request->boolean('is_featured', false),
        'description' => $request->description,
        'brand_id'    => $request->filled('brand_id') ? $request->brand_id : null,
        'category_id' => $request->category_id,
        'store_id'    => $request->store_id,
        'updated_by'  => Auth::id(),
      ]);

      DB::commit();

      Cache::forget('storefront.categories_with_count');
      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');

      return redirect()->route('dashboard.products.index')->with('success', 'Product berhasil diperbarui.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.products.edit', $product->slug)->with('error', 'Gagal memperbarui product.');
    }
  }

  /**
   * Soft delete the specified product.
   */
  public function destroy(Product $product)
  {
    Gate::authorize('delete', $product);

    DB::beginTransaction();
    try {
      $product->deleted_by = Auth::id();
      $product->save();
      $product->delete();

      DB::commit();

      Cache::forget('storefront.categories_with_count');
      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');
      Cache::forget('dashboard.products_count.admin');
      Cache::forget('dashboard.products_count.user.' . Auth::id());

      return redirect()->route('dashboard.products.index')->with('success', 'Product berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.products.index')->withErrors(['error' => 'Gagal menghapus product.']);
    }
  }

  /**
   * Soft delete multiple selected products.
   */
  public function bulk_destroy(Request $request)
  {
    Gate::authorize('deleteAny', Product::class);

    $validate = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.products.index')->withErrors($validate);
    }

    /** @var User $user */
    $user = Auth::user();

    DB::beginTransaction();
    try {
      $query = Product::whereIn('id_product', $request->ids);

      if (! $user->hasRole('admin')) {
        $allowed_store_ids = $user->hasRole('staff')
          ? $user->staffs()->where('is_active', true)->pluck('store_id')->all()
          : $user->owners()->pluck('store_id')->all();
        $query->whereIn('store_id', $allowed_store_ids);
      }

      $query->update([
        'deleted_at' => now(),
        'deleted_by' => Auth::id(),
      ]);

      DB::commit();

      Cache::forget('storefront.categories_with_count');
      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');
      Cache::forget('dashboard.products_count.admin');
      Cache::forget('dashboard.products_count.user.' . $user->id_user);

      return redirect()->route('dashboard.products.index')->with('success', 'Product terpilih berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.products.index')->withErrors(['error' => 'Gagal menghapus product terpilih.']);
    }
  }

  /**
   * Permanently delete a product and its related variants and local images (admin only).
   */
  public function hard_destroy(Product $product)
  {
    Gate::authorize('forceDelete', $product);

    DB::beginTransaction();
    try {
      $variant_ids = ProductVariant::withTrashed()
        ->where('product_id', $product->id_product)
        ->pluck('id_product_variant')
        ->all();

      $image_paths = [];
      if (count($variant_ids) > 0) {
        $image_paths = ProductImage::withTrashed()
          ->whereIn('product_variant_id', $variant_ids)
          ->pluck('image_path')
          ->all();

        ProductImage::withTrashed()->whereIn('product_variant_id', $variant_ids)->forceDelete();
        ProductVariant::withTrashed()->whereIn('id_product_variant', $variant_ids)->forceDelete();
      }

      $product->forceDelete();

      DB::commit();

      Cache::forget('storefront.categories_with_count');
      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');
      Cache::forget('dashboard.products_count.admin');
      Cache::forget('dashboard.products_count.user.' . Auth::id());

      foreach ($image_paths as $image_path) {
        if ($image_path &&
          Storage::disk('public')->exists($image_path)
        ) {
          Storage::disk('public')->delete($image_path);
        }
      }

      return redirect()->route('dashboard.products.index')->with('success', 'Product berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.products.index')->withErrors(['error' => 'Gagal menghapus product secara permanen.']);
    }
  }

  /**
   * Permanently delete multiple products and their related variants and local images (admin only).
   */
  public function bulk_hard_destroy(Request $request)
  {
    Gate::authorize('forceDeleteAny', Product::class);

    $validate = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.products.index')->withErrors($validate);
    }

    DB::beginTransaction();
    try {
      $product_ids = Product::withTrashed()
        ->whereIn('id_product', $request->ids)
        ->pluck('id_product')
        ->all();

      $image_paths = [];
      if (count($product_ids) > 0) {
        $variant_ids = ProductVariant::withTrashed()
          ->whereIn('product_id', $product_ids)
          ->pluck('id_product_variant')
          ->all();

        if (count($variant_ids) > 0) {
          $image_paths = ProductImage::withTrashed()
            ->whereIn('product_variant_id', $variant_ids)
            ->pluck('image_path')
            ->all();

          ProductImage::withTrashed()->whereIn('product_variant_id', $variant_ids)->forceDelete();
          ProductVariant::withTrashed()->whereIn('id_product_variant', $variant_ids)->forceDelete();
        }

        Product::withTrashed()->whereIn('id_product', $product_ids)->forceDelete();
      }

      DB::commit();

      Cache::forget('storefront.categories_with_count');
      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');
      Cache::forget('dashboard.products_count.admin');
      Cache::forget('dashboard.products_count.user.' . Auth::id());

      foreach ($image_paths as $image_path) {
        if ($image_path &&
          Storage::disk('public')->exists($image_path)
        ) {
          Storage::disk('public')->delete($image_path);
        }
      }

      return redirect()->route('dashboard.products.index')->with('success', 'Product terpilih berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.products.index')->withErrors(['error' => 'Gagal menghapus permanen product terpilih.']);
    }
  }
}
