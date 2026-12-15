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
    Schema::create('discount_product_variants', function (Blueprint $table) {
      $table->string('id_discount_product_variant', 50)->primary();
      $table->string('product_discount_id', 50)->index();
      $table->foreign('product_discount_id')->references('id_product_discount')->on('product_discounts')->cascadeOnDelete();
      $table->string('product_variant_id', 50)->index();
      $table->foreign('product_variant_id')->references('id_product_variant')->on('product_variants')->cascadeOnDelete();

      // index
      $table->index(['product_discount_id', 'product_variant_id'], 'discount_product_variants_index');
      $table->index(['product_variant_id', 'deleted_at', 'product_discount_id'], 'discount_product_variants_variant_index');

      $table->timestamps();
      $table->string('created_by')->nullable();
      $table->string('updated_by')->nullable();
      $table->softDeletes();
      $table->string('deleted_by')->nullable();
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('discount_product_variants');
  }
};
