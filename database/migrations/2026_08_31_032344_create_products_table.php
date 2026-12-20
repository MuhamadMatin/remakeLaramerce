<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Run the migrations.
   */
  public function up(): void
  {
    Schema::create('products', function (Blueprint $table) {
      $table->string('id_product', 50)->primary();
      $table->string('name');
      $table->string('slug')->unique();
      $table->boolean('is_active')->default(1);
      $table->boolean('is_featured')->default(1);
      $table->text('description')->nullable();
      $table->string('brand_id')->nullable();
      $table->string('category_id');
      $table->string('store_id');
      $table->timestamps();
      $table->string('created_by')->nullable();
      $table->string('updated_by')->nullable();
      $table->softDeletes();
      $table->string('deleted_by')->nullable();

      // index
      $table->index(['deleted_at', 'created_at']);
      $table->index(['deleted_at', 'is_active', 'created_at']);
      $table->index(['deleted_at', 'is_active', 'is_featured', 'created_at']);
      $table->index(['category_id', 'brand_id', 'is_active', 'deleted_at', 'created_at'], 'products_category_brand_index');
      $table->index(['category_id', 'is_active', 'deleted_at', 'created_at'], 'products_category_index');
      $table->index(['brand_id', 'is_active', 'deleted_at', 'created_at'], 'products_brand_index');
      $table->index(['deleted_at', 'store_id', 'created_at']);
      // fulltext index for search
      $table->fullText(['name', 'slug']);

      $table->foreign('brand_id')->references('id_brand')->on('brands')->nullOnDelete();
      $table->foreign('category_id')->references('id_category')->on('categories')->cascadeOnDelete();
      $table->foreign('store_id')->references('id_store')->on('stores')->cascadeOnDelete();
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('products');
  }
};
