<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
  use WithoutModelEvents;

  /**
   * Seed the application's database.
   */
  public function run(): void
  {
    $has_existing_users = User::exists();

    $this->call(RolePermissionSeeder::class);

    if ($has_existing_users) {
      UserSeeder::seed_default_accounts();
      StaffSeeder::seed_default_staff();
      return;
    }

    echo "Seeder & Factory berjalan \n";

    $this->call(CategorySeeder::class);
    $this->call(BrandSeeder::class);
    $this->call(UserSeeder::class);
    $this->call(UserAddressSeeder::class);
    $this->call(OwnerSeeder::class);
    $this->call(StoreSeeder::class);
    $this->call(StoreAddressSeeder::class);
    $this->call(StaffSeeder::class);
    $this->call(ProductSeeder::class);
    $this->call(ProductVariantSeeder::class);
    $this->call(ProductImageSeeder::class);
    $this->call(ProductDiscountSeeder::class);
    $this->call(DiscountProductVariantSeeder::class);
    $this->call(VoucherSeeder::class);
    $this->call(VoucherCategorySeeder::class);
    $this->call(CheckoutSeeder::class);

    echo "Seeder & Factory selesai \n";
  }
}
