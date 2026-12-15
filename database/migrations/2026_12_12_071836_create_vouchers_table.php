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
    Schema::create('vouchers', function (Blueprint $table) {
      $table->string('id_voucher', 50)->primary();
      $table->string('store_id', 50)->nullable()->index();
      $table->foreign('store_id')->references('id_store')->on('stores')->cascadeOnDelete();
      $table->string('code', 50)->unique();
      $table->string('name');
      $table->text('description')->nullable();
      $table->string('discount_type', 20)->default('percentage')->comment('percentage or fixed');
      $table->decimal('discount_value', 12, 2);
      $table->decimal('min_purchase', 12, 2)->default(0);
      $table->decimal('max_discount', 12, 2)->nullable();
      $table->unsignedInteger('max_apply')->nullable();
      $table->unsignedInteger('max_apply_per_user')->nullable();
      $table->unsignedInteger('used_count')->default(0);
      $table->boolean('is_stackable')->default(true);
      $table->boolean('is_active')->default(true)->index();
      $table->dateTime('start_date')->index();
      $table->dateTime('end_date')->index();
      $table->timestamps();
      $table->string('created_by')->nullable();
      $table->string('updated_by')->nullable();
      $table->softDeletes();
      $table->string('deleted_by')->nullable();

      // index
      $table->index(['deleted_at', 'is_active', 'start_date', 'end_date']);
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('vouchers');
  }
};
