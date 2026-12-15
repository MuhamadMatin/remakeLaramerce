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
    Schema::create('checkouts', function (Blueprint $table) {
      $table->string('id_checkout', 50)->primary();
      $table->string('checkout_code', 50)->unique();
      $table->string('user_id', 50)->index();
      $table->foreign('user_id')->references('id_user')->on('users');
      $table->string('user_address_id', 50)->nullable()->index();
      $table->foreign('user_address_id')->references('id_user_address')->on('user_addresses')->nullOnDelete();
      $table->string('cart_id', 50)->nullable()->index();
      $table->foreign('cart_id')->references('id_cart')->on('carts')->nullOnDelete();
      $table->string('source', 20)->default('cart');

      // recipient detail
      $table->string('recipient_name');
      $table->string('recipient_phone', 30)->nullable();
      $table->string('recipient_email')->nullable();
      $table->text('shipping_address');
      $table->string('shipping_zip_code', 20)->nullable();
      $table->string('shipping_label', 50)->nullable();
      $table->string('shipping_method', 30);
      $table->decimal('shipping_cost', 12, 2)->default(0);
      $table->string('payment_method', 30);
      $table->string('payment_status', 20)->default('unpaid');
      $table->decimal('subtotal', 12, 2);
      $table->decimal('product_discount_total', 12, 2)->default(0);
      $table->decimal('voucher_discount_total', 12, 2)->default(0);
      $table->decimal('total_price', 12, 2);
      $table->string('status', 20)->default('new');
      $table->text('notes')->nullable();
      $table->timestamps();
      $table->string('created_by')->nullable();
      $table->string('updated_by')->nullable();
      $table->softDeletes();
      $table->string('deleted_by')->nullable();

      // index
      $table->index(['deleted_at', 'user_id', 'created_at']);
      $table->index(['deleted_at', 'status', 'created_at']);
      $table->fullText(['checkout_code', 'recipient_name']);
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('checkouts');
  }
};
