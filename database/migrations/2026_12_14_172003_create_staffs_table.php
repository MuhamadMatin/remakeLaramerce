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
    Schema::create('staffs', function (Blueprint $table) {
      $table->string('id_staff', 50)->primary();
      $table->string('user_id', 50)->index();
      $table->string('store_id', 50)->index();
      $table->boolean('is_active')->default(true);
      $table->timestamps();
      $table->string('created_by')->nullable();
      $table->string('updated_by')->nullable();
      $table->softDeletes();
      $table->string('deleted_by')->nullable();

      $table->unique(['user_id', 'store_id']);

      $table->foreign('user_id')->references('id_user')->on('users')->cascadeOnDelete();
      $table->foreign('store_id')->references('id_store')->on('stores')->cascadeOnDelete();
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('staffs');
  }
};
