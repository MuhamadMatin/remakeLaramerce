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
    Schema::create('voucher_categories', function (Blueprint $table) {
      $table->string('id_voucher_category', 50)->primary();
      $table->string('voucher_id', 50)->index();
      $table->foreign('voucher_id')->references('id_voucher')->on('vouchers')->cascadeOnDelete();
      $table->string('category_id', 50)->index();
      $table->foreign('category_id')->references('id_category')->on('categories')->cascadeOnDelete();

      // index
      $table->index(['voucher_id', 'category_id'], 'voucher_categories_index');
      $table->index(['voucher_id', 'deleted_at', 'category_id']);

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
    Schema::dropIfExists('voucher_categories');
  }
};
