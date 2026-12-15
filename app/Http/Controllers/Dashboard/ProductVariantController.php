<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProductVariantController extends Controller
{
  /**
   * Display a listing of variants for the given product.
   */
  public function index(Request $request, Product $product)
  {
    Gate::authorize('viewAny', [ProductVariant::class, $product]);

    $product->load([
      'category:id_category,name',
      'brand:id_brand,name',
      'store:id_store,name',
    ]);

    $query = ProductVariant::select([
      'id_product_variant', 'name', 'slug',
      'sku', 'price', 'stock',
      'weight', 'color', 'size',
      'is_variant_active', 'product_id', 'created_at',
      'deleted_at', 'deleted_by',
    ])
      ->where('product_id', $product->id_product)
      ->with(['primary_image:id_product_image,product_variant_id,image_path,is_primary']);

    /** @var User $user */
    $user = Auth::user();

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
        $query->whereFullText(['name', 'slug', 'sku', 'color', 'size'], $search_term);
      } else {
        $query->where(function ($sub_query) use ($search_term) {
          $sub_query->where('name', 'like', "{$search_term}%")
            ->orWhere('slug', 'like', "{$search_term}%")
            ->orWhere('sku', 'like', "{$search_term}%")
            ->orWhere('color', 'like', "{$search_term}%")
            ->orWhere('size', 'like', "{$search_term}%");
        });
      }
    }

    // Status filter
    if ($request->filled('is_variant_active')) {
      $query->where('is_variant_active', $request->boolean('is_variant_active'));
    }

    // Date range filter
    if ($request->filled('date_from')) {
      $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
    }

    if ($request->filled('date_to')) {
      $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
    }

    // Safe sorting
    $sort_key       = $request->sort ?? 'created_at';
    $sort_direction = strtolower(($request->direction ?? 'desc')) === 'asc' ? 'asc' : 'desc';
    $allowed_sorts  = ['name', 'slug', 'sku', 'price', 'stock', 'weight', 'color', 'size', 'is_variant_active', 'created_at', 'deleted_at'];

    if (in_array($sort_key, $allowed_sorts, true)) {
      $query->orderBy($sort_key, $sort_direction);
    } else {
      $query->orderBy('created_at', 'desc');
    }

    $per_page = (int) ($request->per_page ?? 10);
    $variants = $query->paginate($per_page)->withQueryString();

    $default_filters = [
      'search'            => '',
      'sort'              => $request->sort ?? '',
      'direction'         => $request->direction ?? '',
      'per_page'          => $request->per_page ?? '',
      'date_from'         => '',
      'date_to'           => '',
      'deleted_records'   => '',
      'is_variant_active' => '',
    ];

    return Inertia('Dashboard/Products/Variants/index', [
      'product'  => $product,
      'variants' => $variants,
      'filters'  => array_merge($default_filters, $request->only(array_keys($default_filters))),
    ]);
  }

  /**
   * Show the form for creating a new product variant.
   */
  public function create(Product $product)
  {
    Gate::authorize('create', [ProductVariant::class, $product]);

    return Inertia('Dashboard/Products/Variants/add', [
      'product' => $product->only(['id_product', 'name', 'slug']),
    ]);
  }

  /**
   * Store a newly created product variant and its images.
   */
  public function store(Request $request, Product $product)
  {
    Gate::authorize('store', [ProductVariant::class, $product]);

    $normalized_slug = Str::slug($request->slug);
    $normalized_sku  = trim($request->sku);

    $payload         = $request->all();
    $payload['slug'] = $normalized_slug;
    $payload['sku']  = $normalized_sku;

    $validate = Validator::make($payload, [
      'name'                => 'required|string|max:255',
      'slug'                => 'required|string|max:255|unique:product_variants,slug',
      'sku'                 => 'required|string|max:100|unique:product_variants,sku',
      'price'               => 'required|integer|min:0',
      'stock'               => 'required|integer|min:0',
      'weight'              => 'required|integer|min:1',
      'color'               => 'nullable|string|max:100',
      'size'                => 'nullable|string|max:100',
      'description'         => 'nullable|string',
      'is_variant_active'   => 'boolean',
      'images'              => 'sometimes|array|max:10',
      'images.*'            => 'image|mimes:jpg,jpeg,png,webp|max:2048',
      'primary_image_index' => 'nullable|integer|min:0',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.products.variants.create', $product->slug)
        ->withErrors($validate)->withInput();
    }

    $stored_paths = [];

    DB::beginTransaction();
    try {
      $variant = ProductVariant::create([
        'id_product_variant' => strtotime(now()) . uniqid(),
        'name'               => $request->name,
        'slug'               => $normalized_slug,
        'description'        => $request->description,
        'is_variant_active'  => $request->boolean('is_variant_active', true),
        'sku'                => $normalized_sku,
        'weight'             => $request->weight,
        'stock'              => $request->stock,
        'price'              => $request->price,
        'color'              => $request->filled('color') ? $request->color : null,
        'size'               => $request->filled('size') ? $request->size : null,
        'product_id'         => $product->id_product,
        'created_by'         => Auth::id(),
      ]);

      $uploaded_files = $request->file('images', []);
      if (is_array($uploaded_files) && count($uploaded_files) > 0) {
        $primary_index = (int) ($request->primary_image_index ?? 0);
        if ($primary_index < 0 || $primary_index >= count($uploaded_files)) {
          $primary_index = 0;
        }

        foreach ($uploaded_files as $image_index => $uploaded_file) {
          $stored_path    = $uploaded_file->store('products/variants', 'public');
          $stored_paths[] = $stored_path;

          ProductImage::create([
            'id_product_image'   => strtotime(now()) . uniqid(),
            'image_path'         => $stored_path,
            'is_primary'         => $image_index === $primary_index,
            'product_variant_id' => $variant->id_product_variant,
            'created_by'         => Auth::id(),
          ]);
        }
      }

      DB::commit();

      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');

      if ($request->boolean('create_another')) {
        return redirect()->route('dashboard.products.variants.create', $product->slug)
          ->with('success', 'Variant berhasil ditambahkan.');
      }

      return redirect()->route('dashboard.products.variants.index', $product->slug)
        ->with('success', 'Variant berhasil ditambahkan.');
    } catch (\Throwable $e) {
      DB::rollBack();

      foreach ($stored_paths as $stored_path) {
        if ($stored_path &&
          Storage::disk('public')->exists($stored_path)
        ) {
          Storage::disk('public')->delete($stored_path);
        }
      }

      return redirect()->route('dashboard.products.variants.create', $product->slug)
        ->with('error', 'Gagal menambahkan variant.');
    }
  }

  /**
   * Show the form for editing the specified product variant.
   */
  public function edit(Product $product, ProductVariant $variant)
  {
    Gate::authorize('edit', [$variant, $product]);
    if (! $product->variants()->where('id_product_variant', $variant->id_product_variant)->exists()) {
      abort(404);
    }

    $variant->load([
      'images' => function ($image_query) {
        $image_query->select(['id_product_image', 'product_variant_id', 'image_path', 'is_primary'])
          ->orderByDesc('is_primary')
          ->orderBy('created_at', 'asc');
      },
    ]);

    return Inertia('Dashboard/Products/Variants/edit', [
      'product' => $product->only(['id_product', 'name', 'slug']),
      'variant' => $variant,
    ]);
  }

  /**
   * Update the specified product variant and reconcile its images.
   */
  public function update(Request $request, Product $product, ProductVariant $variant)
  {
    Gate::authorize('update', [$variant, $product]);
    if (! $product->variants()->where('id_product_variant', $variant->id_product_variant)->exists()) {
      abort(404);
    }

    $can_edit_sku    = Gate::allows('updateSku', ProductVariant::class);
    $normalized_slug = Str::slug($request->slug);
    $normalized_sku  = $can_edit_sku ? trim($request->sku) : $variant->sku;

    $payload         = $request->all();
    $payload['slug'] = $normalized_slug;
    $payload['sku']  = $normalized_sku;

    $validate = Validator::make($payload, [
      'name'                 => 'required|string|max:255',
      'slug'                 => 'required|string|max:255|unique:product_variants,slug,' . $variant->id_product_variant . ',id_product_variant',
      'sku'                  => 'required|string|max:100|unique:product_variants,sku,' . $variant->id_product_variant . ',id_product_variant',
      'price'                => 'required|integer|min:0',
      'stock'                => 'required|integer|min:0',
      'weight'               => 'required|integer|min:1',
      'color'                => 'nullable|string|max:100',
      'size'                 => 'nullable|string|max:100',
      'description'          => 'nullable|string',
      'is_variant_active'    => 'boolean',
      'images'               => 'sometimes|array|max:10',
      'images.*'             => 'image|mimes:jpg,jpeg,png,webp|max:2048',
      'deleted_image_ids'    => 'sometimes|array',
      'deleted_image_ids.*'  => 'string',
      'primary_image_target' => 'nullable|string',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.products.variants.edit', [$product->slug, $variant->slug])
        ->withErrors($validate)->withInput();
    }

    $stored_paths    = [];
    $paths_to_delete = [];

    DB::beginTransaction();
    try {
      $variant->update([
        'name'              => $request->name,
        'slug'              => $normalized_slug,
        'description'       => $request->description,
        'is_variant_active' => $request->boolean('is_variant_active', true),
        'sku'               => $normalized_sku,
        'weight'            => $request->weight,
        'stock'             => $request->stock,
        'price'             => $request->price,
        'color'             => $request->filled('color') ? $request->color : null,
        'size'              => $request->filled('size') ? $request->size : null,
        'updated_by'        => Auth::id(),
      ]);

      // Remove deleted images
      $deleted_image_ids = $request->input('deleted_image_ids', []);
      if (is_array($deleted_image_ids) && count($deleted_image_ids) > 0) {
        $images_to_remove = ProductImage::where('product_variant_id', $variant->id_product_variant)
          ->whereIn('id_product_image', $deleted_image_ids)
          ->get();

        foreach ($images_to_remove as $image_record) {
          $paths_to_delete[] = $image_record->image_path;
          $image_record->forceDelete();
        }
      }

      // Store newly uploaded images
      $new_image_ids  = [];
      $uploaded_files = $request->file('images', []);
      if (is_array($uploaded_files) && count($uploaded_files) > 0) {
        foreach ($uploaded_files as $image_index => $uploaded_file) {
          $stored_path    = $uploaded_file->store('products/variants', 'public');
          $stored_paths[] = $stored_path;

          $created_image = ProductImage::create([
            'id_product_image'   => strtotime(now()) . uniqid(),
            'image_path'         => $stored_path,
            'is_primary'         => false,
            'product_variant_id' => $variant->id_product_variant,
            'created_by'         => Auth::id(),
          ]);

          $new_image_ids[$image_index] = $created_image->id_product_image;
        }
      }

      // Reconcile primary image
      $remaining_images = ProductImage::where('product_variant_id', $variant->id_product_variant)
        ->orderByDesc('is_primary')
        ->orderBy('created_at', 'asc')
        ->get();

      if ($remaining_images->isNotEmpty()) {
        $primary_target    = ($request->input('primary_image_target') ?? '');
        $primary_image_id  = null;
        $remaining_id_list = $remaining_images->pluck('id_product_image')->all();

        if (str_starts_with($primary_target, 'existing:')) {
          $candidate_id = substr($primary_target, strlen('existing:'));
          if (in_array($candidate_id, $remaining_id_list, true)) {
            $primary_image_id = $candidate_id;
          }
        } elseif (str_starts_with($primary_target, 'new:')) {
          $candidate_index = substr($primary_target, strlen('new:'));
          if (isset($new_image_ids[$candidate_index])) {
            $primary_image_id = $new_image_ids[$candidate_index];
          }
        }

        if (! $primary_image_id) {
          $primary_image_id = $remaining_images->first()->id_product_image;
        }

        ProductImage::where('product_variant_id', $variant->id_product_variant)
          ->update(['is_primary' => false]);

        ProductImage::where('id_product_image', $primary_image_id)
          ->update(['is_primary' => true]);
      }

      DB::commit();

      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');

      foreach ($paths_to_delete as $old_path) {
        if (
          $old_path &&
          ! str_starts_with($old_path, 'http://') &&
          ! str_starts_with($old_path, 'https://') &&
          ! str_starts_with($old_path, '/') &&
          Storage::disk('public')->exists($old_path)
        ) {
          Storage::disk('public')->delete($old_path);
        }
      }

      return redirect()->route('dashboard.products.variants.index', $product->slug)
        ->with('success', 'Variant berhasil diperbarui.');
    } catch (\Throwable $e) {
      DB::rollBack();

      foreach ($stored_paths as $stored_path) {
        if ($stored_path &&
          Storage::disk('public')->exists($stored_path)
        ) {
          Storage::disk('public')->delete($stored_path);
        }
      }

      return redirect()->route('dashboard.products.variants.edit', [$product->slug, $variant->slug])
        ->with('error', 'Gagal memperbarui variant.');
    }
  }

  /**
   * Soft delete the specified product variant.
   */
  public function destroy(Product $product, ProductVariant $variant)
  {
    Gate::authorize('delete', [$variant, $product]);
    if (! $product->variants()->where('id_product_variant', $variant->id_product_variant)->exists()) {
      abort(404);
    }

    DB::beginTransaction();
    try {
      $variant->deleted_by = Auth::id();
      $variant->save();
      $variant->delete();

      DB::commit();

      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');

      return redirect()->route('dashboard.products.variants.index', $product->slug)
        ->with('success', 'Variant berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.products.variants.index', $product->slug)
        ->withErrors(['error' => 'Gagal menghapus variant.']);
    }
  }

  /**
   * Soft delete multiple selected variants belonging to the given product.
   */
  public function bulk_destroy(Request $request, Product $product)
  {
    Gate::authorize('deleteAny', [ProductVariant::class, $product]);

    $validate = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.products.variants.index', $product->slug)->withErrors($validate);
    }

    DB::beginTransaction();
    try {
      ProductVariant::where('product_id', $product->id_product)
        ->whereIn('id_product_variant', $request->ids)
        ->update([
          'deleted_at' => now(),
          'deleted_by' => Auth::id(),
        ]);

      DB::commit();

      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');

      return redirect()->route('dashboard.products.variants.index', $product->slug)
        ->with('success', 'Variant terpilih berhasil dihapus.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.products.variants.index', $product->slug)
        ->withErrors(['error' => 'Gagal menghapus variant terpilih.']);
    }
  }

  /**
   * Permanently delete a product variant and its local images (admin only).
   */
  public function hard_destroy(Product $product, ProductVariant $variant)
  {
    Gate::authorize('forceDelete', $variant);
    if (! $product->variants()->withTrashed()->where('id_product_variant', $variant->id_product_variant)->exists()) {
      abort(404);
    }

    DB::beginTransaction();
    try {
      $image_paths = ProductImage::withTrashed()
        ->where('product_variant_id', $variant->id_product_variant)
        ->pluck('image_path')
        ->all();

      ProductImage::withTrashed()
        ->where('product_variant_id', $variant->id_product_variant)
        ->forceDelete();

      $variant->forceDelete();

      DB::commit();

      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');

      foreach ($image_paths as $image_path) {
        if ($image_path &&
          Storage::disk('public')->exists($image_path)
        ) {
          Storage::disk('public')->delete($image_path);
        }
      }

      return redirect()->route('dashboard.products.variants.index', $product->slug)
        ->with('success', 'Variant berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.products.variants.index', $product->slug)
        ->withErrors(['error' => 'Gagal menghapus variant secara permanen.']);
    }
  }

  /**
   * Permanently delete multiple variants and their local images (admin only).
   */
  public function bulk_hard_destroy(Request $request, Product $product)
  {
    Gate::authorize('forceDeleteAny', ProductVariant::class);

    $validate = Validator::make($request->all(), [
      'ids'   => 'required|array|min:1',
      'ids.*' => 'required|string',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.products.variants.index', $product->slug)->withErrors($validate);
    }

    DB::beginTransaction();
    try {
      $variant_ids = ProductVariant::withTrashed()
        ->where('product_id', $product->id_product)
        ->whereIn('id_product_variant', $request->ids)
        ->pluck('id_product_variant')->all();

      $image_paths = [];
      if (count($variant_ids) > 0) {
        $image_paths = ProductImage::withTrashed()
          ->whereIn('product_variant_id', $variant_ids)
          ->pluck('image_path')->all();

        ProductImage::withTrashed()->whereIn('product_variant_id', $variant_ids)->forceDelete();
        ProductVariant::withTrashed()->whereIn('id_product_variant', $variant_ids)->forceDelete();
      }

      DB::commit();

      Cache::forget('storefront.home_featured');
      Cache::forget('storefront.home_newest');

      foreach ($image_paths as $image_path) {
        if (
          $image_path &&
          Storage::disk('public')->exists($image_path)
        ) {
          Storage::disk('public')->delete($image_path);
        }
      }

      return redirect()->route('dashboard.products.variants.index', $product->slug)
        ->with('success', 'Variant terpilih berhasil dihapus permanen.');
    } catch (\Throwable $e) {
      DB::rollBack();
      return redirect()->route('dashboard.products.variants.index', $product->slug)
        ->withErrors(['error' => 'Gagal menghapus permanen variant terpilih.']);
    }
  }
}
