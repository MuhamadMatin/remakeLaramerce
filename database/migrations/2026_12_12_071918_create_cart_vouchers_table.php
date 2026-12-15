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
    Schema::create('cart_vouchers', function (Blueprint $table) {
      $table->string('id_cart_voucher', 50)->primary();
      $table->string('cart_id', 50)->index();
      $table->foreign('cart_id')->references('id_cart')->on('carts')->cascadeOnDelete();
      $table->string('voucher_id', 50)->index();
      $table->foreign('voucher_id')->references('id_voucher')->on('vouchers')->cascadeOnDelete();

      // index
      $table->index(['cart_id', 'voucher_id'], 'cart_vouchers_index');
      $table->index(['cart_id', 'deleted_at', 'voucher_id']);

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
    Schema::dropIfExists('cart_vouchers');
  }
};
