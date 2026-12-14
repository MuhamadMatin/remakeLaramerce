<?php
namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SettingController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index()
  {
    Gate::authorize('viewAny', Setting::class);

    return Inertia('Dashboard/Settings/index');
  }

  /**
   * Display the specified resource.
   */
  public function show(Setting $setting)
  {
    Gate::authorize('show', $setting);
  }

  /**
   * Show the form for creating a new resource.
   */
  public function create()
  {
    Gate::authorize('create', Setting::class);

    return Inertia('Dashboard/Settings/add');
  }

  /**
   * Store a newly created resource in storage.
   */
  public function store(Request $request)
  {
    Gate::authorize('store', Setting::class);
  }

  /**
   * Show the form for editing the specified resource.
   */
  public function edit(Setting $setting)
  {
    Gate::authorize('edit', $setting);

    return Inertia('Dashboard/Settings/edit');
  }

  /**
   * Update the specified resource in storage.
   */
  public function update(Request $request, Setting $setting)
  {
    Gate::authorize('update', $setting);
  }

  /**
   * Remove the specified resource from storage.
   */
  public function destroy(Setting $setting)
  {
    Gate::authorize('delete', $setting);
  }
}
