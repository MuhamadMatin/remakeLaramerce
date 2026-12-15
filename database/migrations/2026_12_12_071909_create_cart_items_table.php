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
    Schema::create('cart_items', function (Blueprint $table) {
      $table->string('id_cart_item', 50)->primary();
      $table->string('cart_id', 50)->index();
      $table->foreign('cart_id')->references('id_cart')->on('carts')->cascadeOnDelete();
      $table->string('product_variant_id', 50)->index();
      $table->foreign('product_variant_id')->references('id_product_variant')->on('product_variants')->cascadeOnDelete();
      $table->boolean('is_selected')->default(true);
      $table->unsignedInteger('qty')->default(1);
      $table->unsignedInteger('price_unit');
      $table->index(['cart_id', 'product_variant_id'], 'cart_items_index');
      $table->index(['cart_id', 'deleted_at', 'product_variant_id']);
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
    Schema::dropIfExists('cart_items');
  }
};
