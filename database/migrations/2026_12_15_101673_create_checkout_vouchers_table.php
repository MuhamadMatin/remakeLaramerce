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
    Schema::create('checkout_vouchers', function (Blueprint $table) {
      $table->string('id_checkout_voucher', 50)->primary();
      $table->string('checkout_id', 50)->index();
      $table->foreign('checkout_id')->references('id_checkout')->on('checkouts')->cascadeOnDelete();
      $table->string('voucher_id', 50)->nullable()->index();
      $table->foreign('voucher_id')->references('id_voucher')->on('vouchers')->nullOnDelete();
      $table->string('code', 50);
      $table->decimal('discount_amount', 12, 2);
      $table->timestamps();
      $table->string('created_by')->nullable();
      $table->string('updated_by')->nullable();
      $table->softDeletes();
      $table->string('deleted_by')->nullable();

      // index
      $table->index(['checkout_id', 'deleted_at']);
      $table->index(['voucher_id', 'deleted_at']);
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('checkout_vouchers');
  }
};
