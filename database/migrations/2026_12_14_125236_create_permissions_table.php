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
    Schema::create('permissions', function (Blueprint $table) {
      $table->string('id_permission', 50)->primary();
      $table->string('name');
      $table->string('slug', 120)->unique();
      $table->string('module', 64)->index();
      $table->text('description')->nullable();
      $table->timestamps();
      $table->string('created_by')->nullable();
      $table->string('updated_by')->nullable();
      $table->softDeletes();
      $table->string('deleted_by')->nullable();

      // Index
      $table->index(['deleted_at', 'module', 'name']);
      // fulltext index for search
      $table->fullText(['name', 'slug', 'module']);
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('permissions');
  }
};
