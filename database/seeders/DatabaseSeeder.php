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

    $seeder_classes = [
      CategorySeeder::class,
      BrandSeeder::class,
      UserSeeder::class,
      UserAddressSeeder::class,
      OwnerSeeder::class,
      StoreSeeder::class,
      StoreAddressSeeder::class,
      StaffSeeder::class,
      ProductSeeder::class,
      ProductVariantSeeder::class,
      ProductImageSeeder::class,
      ProductDiscountSeeder::class,
      DiscountProductVariantSeeder::class,
      VoucherSeeder::class,
      VoucherCategorySeeder::class,
      CartSeeder::class,
      CheckoutSeeder::class,
    ];

    foreach ($seeder_classes as $seeder_class) {
      $this->call($seeder_class);
    }

    echo "Seeder & Factory selesai \n";
  }
}
