<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
  use WithoutModelEvents;

  /**
   * Print table data_length and index_length from information_schema.TABLES.
   */
  public static function print_table_sizes_report(?Command $command = null): void
  {
    $driver = DB::connection()->getDriverName();
    if (! in_array($driver, ['mysql', 'mariadb'], true)) {
      return;
    }

    $rows = DB::select("
      SELECT
        TABLE_NAME AS table_name,
        DATA_LENGTH AS data_length,
        INDEX_LENGTH AS index_length,
        ROUND((DATA_LENGTH + INDEX_LENGTH) / 1024 / 1024, 2) AS total_mb
      FROM information_schema.TABLES
      WHERE TABLE_SCHEMA = DATABASE()
      ORDER BY (DATA_LENGTH + INDEX_LENGTH) DESC, TABLE_NAME ASC
    ");

    if (empty($rows)) {
      return;
    }

    $output_line = static function (string $message) use ($command): void {
      if ($command) {
        $command->line($message);
      } else {
        echo $message . PHP_EOL;
      }
    };

    $output_line('');
    $output_line('=== Ukuran Tabel (information_schema.TABLES) ===');
    $output_line(sprintf('%-30s | %15s | %15s | %10s', 'table_name', 'data_length', 'index_length', 'total_mb'));
    $output_line(str_repeat('-', 79));

    $sum_data  = 0;
    $sum_index = 0;

    foreach ($rows as $row) {
      $data_len  = (int) $row->data_length;
      $index_len = (int) $row->index_length;
      $sum_data  += $data_len;
      $sum_index += $index_len;

      $output_line(sprintf(
        '%-30s | %15s | %15s | %7.2f MB',
        $row->table_name,
        number_format($data_len),
        number_format($index_len),
        (float) $row->total_mb
      ));
    }

    $output_line(str_repeat('-', 79));
    $output_line(sprintf(
      '%-30s | %15s | %15s | %7.2f MB',
      'TOTAL',
      number_format($sum_data),
      number_format($sum_index),
      round(($sum_data + $sum_index) / 1024 / 1024, 2)
    ));
    $output_line('');
  }

  /**
   * Seed the application's database.
   */
  public function run(): void
  {
    $total_started_at   = microtime(true);
    $has_existing_users = User::exists();

    $this->call(RolePermissionSeeder::class);

    if ($has_existing_users) {
      UserSeeder::seed_default_accounts();
      StaffSeeder::seed_default_staff();
      self::print_table_sizes_report($this->command);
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

    $timings = [];

    foreach ($seeder_classes as $seeder_class) {
      $started_at = microtime(true);
      $this->call($seeder_class);
      $timings[$seeder_class] = round(microtime(true) - $started_at, 2);
    }

    $total_elapsed = round(microtime(true) - $total_started_at, 2);

    echo "Seeder & Factory selesai \n";
    echo "\n=== Ringkasan Waktu Proses Seeder ===\n";
    foreach ($timings as $seeder_class => $duration) {
      echo sprintf("%-45s : %.2fs\n", class_basename($seeder_class), $duration);
    }
    echo sprintf("%-45s : %.2fs\n", 'TOTAL WAKTU', $total_elapsed);

    self::print_table_sizes_report($this->command);
  }
}
