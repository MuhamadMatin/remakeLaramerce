<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  /**
   * Run the migrations.
   */
  public function up(): void
  {
    Schema::create('product_variants', function (Blueprint $table) {
      $table->string('id_product_variant', 50)->primary();
      $table->string('name');
      $table->string('slug')->unique();
      $table->text('description')->nullable();
      $table->boolean('is_variant_active')->default(1);
      $table->string('sku')->unique();
      $table->integer('weight');
      $table->integer('stock');
      $table->integer('price');
      $table->string('color')->nullable();
      $table->string('size')->nullable();
      $table->string('product_id');
      $table->timestamps();
      $table->string('created_by')->nullable();
      $table->string('updated_by')->nullable();
      $table->softDeletes();
      $table->string('deleted_by')->nullable();

      // index
      $table->index(['product_id', 'deleted_at', 'price', 'stock']);
      $table->index(['deleted_at', 'price', 'product_id']);

      if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
        $table->fullText(['name', 'slug', 'sku', 'color', 'size']);
      }

      $table->foreign('product_id')->references('id_product')->on('products')->cascadeOnDelete();
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('product_variants');
  }
};
