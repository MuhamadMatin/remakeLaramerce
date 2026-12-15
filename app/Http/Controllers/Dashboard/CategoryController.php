<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index(Request $request)
  {
    Gate::authorize('viewAny', Category::class);

    $query = Category::select([
      'id_category', 'name', 'slug',
      'description', 'created_at', 'deleted_at', 'deleted_by',
    ]);

    if ($request->filled('search')) {
      $search_term = trim($request->search);

      if (strlen($search_term) >= 3) {
        $query->whereFullText(['name', 'slug'], $search_term);
      } else {
        $query->where(function ($sub_query) use ($search_term) {
          $sub_query->where('name', 'like', "{$search_term}%")
            ->orWhere('slug', 'like', "{$search_term}%");
        });
      }
    }

    if ($request->date_from) {
      $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
    }

    if ($request->date_to) {
      $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
    }

    $query->orderBy($request->sort ?? 'name', $request->direction ?? 'asc');

    $per_page   = $request->per_page ?? 10;
    $categories = $query->paginate($per_page)->withQueryString();

    return Inertia('Dashboard/Categories/index', [
      'categories' => $categories,
      'filters'    => $request->only(['search', 'sort', 'direction', 'per_page', 'date_from', 'date_to']),
    ]);
  }

  /**
   * Display the specified resource.
   */
  public function show(Category $category)
  {
    Gate::authorize('show', $category);
  }

  /**
   * Show the form for creating a new resource.
   */
  public function create()
  {
    Gate::authorize('create', Category::class);

    return Inertia('Dashboard/Categories/add');
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', Category::class);
    $validate = Validator::make($request->all(), [
      'name'        => 'required',
      'slug'        => 'required|unique:categories,slug',
      'description' => 'sometimes|nullable',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.categories.create')->withErrors($validate)->withInput();
    }

    DB::beginTransaction();
    try {
      $category = Category::create([
        'id_category' => strtotime(now()) . uniqid(),
        'name'        => $request->name,
        'slug'        => Str::slug($request->slug),
        'description' => $request->description,
        'created_by'  => Auth::id(),
        'created_at'  => now(),
      ]);

      DB::commit();
      Cache::forget('storefront.categories_with_count');
      Cache::forget('dashboard.categories_list');
      return redirect()->route('dashboard.categories.index');
    } catch (\Exception $e) {
      DB::rollBack();
      return redirect()->route('dashboard.categories.create')->with('err', 'Failed create category');
    }
  }

  /**
   * Show the form for editing the specified resource.
   */
  public function edit(Category $category)
  {
    Gate::authorize('edit', $category);

    return Inertia('Dashboard/Categories/edit', compact('category'));
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, Category $category)
  {
    Gate::authorize('update', $category);
    $validate = Validator::make($request->all(), [
      'name'        => 'required',
      'slug'        => 'required|unique:categories,slug,' . $category->id_category . ',id_category',
      'description' => 'sometimes|nullable',
    ]);

    if ($validate->fails()) {
      return redirect()->route('dashboard.categories.edit', $category->slug)->withErrors($validate)->withInput();
    }

    DB::beginTransaction();
    try {
      $category->update([
        'name'        => $request->name,
        'slug'        => Str::slug($request->slug),
        'description' => $request->description,
        'created_by'  => Auth::id(),
        'created_at'  => now(),
      ]);

      DB::commit();
      Cache::forget('storefront.categories_with_count');
      Cache::forget('dashboard.categories_list');
      return redirect()->route('dashboard.categories.index');
    } catch (\Exception $e) {
      DB::rollBack();
      return redirect()->route('dashboard.categories.edit', $category->slug)->with('err', 'Failed create category');
    }
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(Category $category)
  {
    Gate::authorize('delete', $category);

    DB::beginTransaction();
    try {
      $category->deleted_at = now();
      $category->deleted_by = Auth::id();
      $category->save();
      $category->delete();

      DB::commit();
      Cache::forget('storefront.categories_with_count');
      Cache::forget('dashboard.categories_list');
      return redirect()->route('dashboard.categories.index')->withSuccess('Success delete category')->withInput();
    } catch (\Throwable $e) {
      DB::rollback();
      return redirect()->route('dashboard.categories.index')->withErrors(['error' => 'Gagal delete category'])->withInput();
    }
  }

  /**
   * Bulk delete categories.
   */
  public function bulkDestroy(Request $request)
  {
    Gate::authorize('deleteAny', Category::class);

    $validate = Validator::make($request->all(), ['ids' => 'required|array']);

    if ($validate->fails()) {
      return redirect()->route('dashboard.categories.index')->withErrors($validate)->withInput();
    }

    try {
      $categories = Category::whereIn('id_category', $request->ids)->update([
        "deleted_at" => now(),
        "deleted_by" => Auth::id(),
      ]);

      DB::commit();
      Cache::forget('storefront.categories_with_count');
      Cache::forget('dashboard.categories_list');
      return redirect()->route('dashboard.categories.index')->withSuccess('Success delete category')->withInput();
    } catch (\Throwable $e) {
      DB::rollback();
      return redirect()->route('dashboard.categories.index')->withErrors(['error' => 'Gagal delete category'])->withInput();
    }
  }
}
