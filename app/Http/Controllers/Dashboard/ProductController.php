<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProductController extends Controller
{
  /**
   * Display a listing of products with variant counts and filters.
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
      'id_product', 'name', 'slug',
      'is_active', 'is_featured', 'description',
      'brand_id', 'category_id', 'store_id',
      'created_at', 'deleted_at', 'deleted_by',
    ])->with(['category:id_category,name', 'brand:id_brand,name', 'store:id_store,name'])
      ->withCount('variants');

    if (! $has_global_scope) {
      $query->whereIn('store_id', $owned_store_ids);
    }

    // Deleted records filter (audit permission required)
    if ($user->hasPermission('records.view_deleted')) {
      if ($request->deleted_records === 'with') {
        $query->withTrashed();
      } elseif ($request->deleted_records === 'only') {
        $query->onlyTrashed();
      }
    }

    // Search filter
    if ($request->filled('search')) {
      $search_term = trim((string) $request->search);
      $query->where(function ($sub_query) use ($search_term) {
        $sub_query->where('name', 'like', "%{$search_term}%")
          ->orWhere('slug', 'like', "%{$search_term}%")
          ->orWhereHas('category', function ($relation_query) use ($search_term) {
            $relation_query->where('name', 'like', "%{$search_term}%");
          })
          ->orWhereHas('brand', function ($relation_query) use ($search_term) {
            $relation_query->where('name', 'like', "%{$search_term}%");
          })
          ->orWhereHas('store', function ($relation_query) use ($search_term) {
            $relation_query->where('name', 'like', "%{$search_term}%");
          });
      });
    }

    // Relation filters
    if ($request->filled('category_id')) {
      $query->where('category_id', $request->category_id);
    }

    if ($request->filled('brand_id')) {
      $query->where('brand_id', $request->brand_id);
    }

    if ($has_global_scope && $request->filled('store_id')) {
      $query->where('store_id', $request->store_id);
    }

    // Boolean filters
    if ($request->filled('is_active')) {
      $query->where('is_active', (bool) ((int) $request->is_active));
    }

    if ($request->filled('is_featured')) {
      $query->where('is_featured', (bool) ((int) $request->is_featured));
    }

    // Date range filter
    if ($request->filled('date_from')) {
      $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
    }

    if ($request->filled('date_to')) {
      $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
    }

    // Safe sorting
    $sort_key       = (string) ($request->sort ?? 'name');
    $sort_direction = strtolower((string) ($request->direction ?? 'asc')) === 'desc' ? 'desc' : 'asc';
    $direct_sorts   = ['name', 'slug', 'variants_count', 'is_active', 'is_featured', 'created_at', 'deleted_at'];

    if (in_array($sort_key, $direct_sorts, true)) {
      $query->orderBy($sort_key, $sort_direction);
    } elseif ($sort_key === 'category') {
      $query->orderBy(
        Category::select('name')->whereColumn('categories.id_category', 'products.category_id')->limit(1),
        $sort_direction
      );
    } elseif ($sort_key === 'brand') {
      $query->orderBy(
        Brand::select('name')->whereColumn('brands.id_brand', 'products.brand_id')->limit(1),
        $sort_direction
      );
    } elseif ($sort_key === 'store') {
      $query->orderBy(
        Store::select('name')->whereColumn('stores.id_store', 'products.store_id')->limit(1),
        $sort_direction
      );
    } else {
      $query->orderBy('name', 'asc');
    }

    $per_page = (int) ($request->per_page ?? 10);
    $products = $query->paginate($per_page)->withQueryString();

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

    $store_query = Store::select(['id_store', 'name'])->orderBy('name', 'asc');
    if (! $has_global_scope) {
      $store_query->whereIn('id_store', $owned_store_ids);
    }

    return Inertia('Dashboard/Products/index', [
      'products'         => $products,
      'filters'          => array_merge($default_filters, $request->only(array_keys($default_filters))),
      'categories'       => Category::select(['id_category', 'name'])->orderBy('name', 'asc')->get(),
      'brands'           => Brand::select(['id_brand', 'name'])->orderBy('name', 'asc')->get(),
      'stores'           => $store_query->get(),
      'is_admin'         => $is_admin,
      'can_filter_store' => $has_global_scope,
    ]);
  }

  /**
   * Show the form for creating a new product.
   */
  public function create()
  {
    Gate::authorize('create', Product::class);

    /** @var User $user */
    $user = Auth::user();

    $store_query = Store::select(['id_store', 'name'])->orderBy('name', 'asc');
    if (! $user->hasRole('admin')) {
      $allowed_store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->all()
        : $user->owners()->pluck('store_id')->all();
      $store_query->whereIn('id_store', $allowed_store_ids);
    }

    return Inertia('Dashboard/Products/add', [
      'categories' => Category::select(['id_category', 'name'])->orderBy('name', 'asc')->get(),
      'brands'     => Brand::select(['id_brand', 'name'])->orderBy('name', 'asc')->get(),
      'stores'     => $store_query->get(),
      'is_admin'   => $user->hasRole('admin'),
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
    $normalized_slug = Str::slug((string) $request->slug);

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
    $user = Auth::user();
    $product->loadCount('variants');

    $store_query = Store::select(['id_store', 'name'])->orderBy('name', 'asc');
    if (! $user->hasRole('admin')) {
      $allowed_store_ids = $user->hasRole('staff')
        ? $user->staffs()->where('is_active', true)->pluck('store_id')->all()
        : $user->owners()->pluck('store_id')->all();
      $store_query->whereIn('id_store', $allowed_store_ids);
    }

    return Inertia('Dashboard/Products/edit', [
      'product'    => $product,
      'categories' => Category::select(['id_category', 'name'])->orderBy('name', 'asc')->get(),
      'brands'     => Brand::select(['id_brand', 'name'])->orderBy('name', 'asc')->get(),
      'stores'     => $store_query->get(),
      'is_admin'   => $user->hasRole('admin'),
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
    $normalized_slug = Str::slug((string) $request->slug);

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
