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
    Schema::table('users', function (Blueprint $table) {
      $table->string('role_id', 50)->nullable()->after('id_user')->index();
      $table->foreign('role_id')->references('id_role')->on('roles')->nullOnDelete();
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::table('users', function (Blueprint $table) {
      $table->dropForeign(['role_id']);
      $table->dropIndex(['role_id']);
      $table->dropColumn('role_id');
    });
  }
};
