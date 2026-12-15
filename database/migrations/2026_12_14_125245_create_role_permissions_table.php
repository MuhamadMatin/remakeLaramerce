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
    Schema::create('role_permissions', function (Blueprint $table) {
      $table->string('id_role_permission', 50)->primary();
      $table->string('role_id', 50)->index();
      $table->string('permission_id', 50)->index();
      $table->timestamps();
      $table->string('created_by')->nullable();
      $table->string('updated_by')->nullable();

      $table->unique(['role_id', 'permission_id']);

      $table->foreign('role_id')->references('id_role')->on('roles')->cascadeOnDelete();
      $table->foreign('permission_id')->references('id_permission')->on('permissions')->cascadeOnDelete();
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('role_permissions');
  }
};
