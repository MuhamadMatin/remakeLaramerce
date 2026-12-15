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
    Schema::create('checkout_items', function (Blueprint $table) {
      $table->string('id_checkout_item', 50)->primary();
      $table->string('checkout_id', 50)->index();
      $table->foreign('checkout_id')->references('id_checkout')->on('checkouts')->cascadeOnDelete();
      $table->string('product_variant_id', 50)->nullable()->index();
      $table->foreign('product_variant_id')->references('id_product_variant')->on('product_variants')->nullOnDelete();
      $table->string('product_id', 50)->nullable()->index();
      $table->foreign('product_id')->references('id_product')->on('products')->nullOnDelete();
      $table->string('store_id', 50)->nullable()->index();
      $table->foreign('store_id')->references('id_store')->on('stores')->nullOnDelete();

      // item
      $table->string('product_name');
      $table->string('variant_name')->nullable();
      $table->string('color')->nullable();
      $table->string('size')->nullable();
      $table->string('sku')->nullable();
      $table->string('image_path')->nullable();
      $table->unsignedInteger('qty');
      $table->decimal('price_unit', 12, 2);
      $table->decimal('discount_unit', 12, 2)->default(0);
      $table->decimal('final_price_unit', 12, 2);
      $table->decimal('subtotal', 12, 2);
      $table->timestamps();
      $table->string('created_by')->nullable();
      $table->string('updated_by')->nullable();
      $table->softDeletes();
      $table->string('deleted_by')->nullable();

      // index
      $table->index(['checkout_id', 'deleted_at']);
      $table->index(['store_id', 'deleted_at', 'checkout_id']);
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('checkout_items');
  }
};
