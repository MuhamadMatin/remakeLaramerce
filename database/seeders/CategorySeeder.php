<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
  public const TOTAL = 3000;
  public const CHUNK = 500;

  /**
   * Run the database seeds.
   */
  public function run(): void
  {
    $started_at = microtime(true);
    DB::disableQueryLog();

    $core_categories = [
      ['name' => 'Smartphones', 'slug' => 'smartphones', 'description' => 'Flagship, mid-range, gaming, and 5G smartphones.'],
      ['name' => 'Foldable Smartphones', 'slug' => 'foldable-smartphones', 'description' => 'Flip and book-style foldable smartphones.'],
      ['name' => 'Laptops & Ultrabooks', 'slug' => 'laptops-ultrabooks', 'description' => 'Ultrabooks, business laptops, student notebooks, and 2-in-1 convertibles.'],
      ['name' => 'Gaming Laptops', 'slug' => 'gaming-laptops', 'description' => 'High-refresh gaming laptops and mobile creator workstations.'],
      ['name' => 'Tablets', 'slug' => 'tablets', 'description' => 'Productivity tablets, stylus tablets, and entertainment slates.'],
      ['name' => 'Chargers & Cables', 'slug' => 'chargers-cables', 'description' => 'GaN fast chargers, USB-C cables, power banks, and wireless chargers.'],
      ['name' => 'Audio & Earbuds', 'slug' => 'audio-earbuds', 'description' => 'True wireless earbuds, ANC headphones, and mobile audio gear.'],
      ['name' => 'Laptop & Phone Accessories', 'slug' => 'laptop-phone-accessories', 'description' => 'Laptop sleeves, USB-C hubs, phone cases, cooling pads, and stands.'],
    ];

    $existing_slugs = array_flip(Category::withTrashed()->pluck('slug')->all());
    $now            = date('Y-m-d H:i:s');
    $rows           = [];

    foreach ($core_categories as $category) {
      if (isset($existing_slugs[$category['slug']])) {
        continue;
      }

      $existing_slugs[$category['slug']] = true;
      $rows[]                            = [
        'id_category' => Str::orderedUuid()->toString(),
        'name'        => $category['name'],
        'slug'        => $category['slug'],
        'description' => $category['description'],
        'created_at'  => $now,
        'updated_at'  => $now,
        'created_by'  => 'seeder',
        'updated_by'  => 'seeder',
      ];
    }

    $current_count = Category::count() + count($rows);
    $remaining     = max(0, self::TOTAL - $current_count);

    $segments = [
      'Smartphones', 'Ultrabooks', 'Gaming Laptops', 'Tablets', 'Wearables',
      'Audio Gear', 'Charging Tech', 'Workstation Gear', 'Smart Home', 'Creator Gear',
      'Mobile Optics', 'Networking', 'Storage Drives', 'Input Devices', 'Display Docks',
    ];
    $sub_types = [
      'Pro Series', 'Lite Edition', 'Studio Line', 'Travel Kit', 'Office Bundle',
      'Gaming Edition', 'Compact Gear', 'Wireless Series', 'Type-C Series', 'Flagship Gear',
      'Student Line', 'Enterprise Gear', 'Outdoor Series', 'Minimalist Line', 'Performance Kit',
    ];
    $modifiers = [
      'Gen 1', 'Gen 2', 'Gen 3', '2026', 'Plus', 'Max', 'Mini', 'Air', 'Ultra', 'Core',
      'Prime', 'Edge', 'Neo', 'Flex',
    ];

    $seq = $current_count;
    for ($i = 0; $i < $remaining; $i++) {
      $seq++;
      $segment  = $segments[$i % count($segments)];
      $sub_type = $sub_types[intdiv($i, count($segments)) % count($sub_types)];
      $modifier = $modifiers[intdiv($i, count($segments) * count($sub_types)) % count($modifiers)];
      $name     = "{$segment} - {$sub_type} {$modifier} #{$seq}";
      $slug     = Str::slug($name);

      while (isset($existing_slugs[$slug])) {
        $seq++;
        $slug = Str::slug("{$segment}-{$sub_type}-{$seq}");
      }
      $existing_slugs[$slug] = true;

      $rows[] = [
        'id_category' => Str::orderedUuid()->toString(),
        'name'        => $name,
        'slug'        => $slug,
        'description' => "Specialized catalog category for {$segment} ({$sub_type}, {$modifier}).",
        'created_at'  => $now,
        'updated_at'  => $now,
        'created_by'  => 'seeder',
        'updated_by'  => 'seeder',
      ];
    }

    if (! empty($rows)) {
      DB::transaction(function () use ($rows) {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
          DB::table('categories')->insert($chunk);
        }
      });
    }

    $elapsed = round(microtime(true) - $started_at, 2);
    if ($this->command) {
      $this->command->info(sprintf('CategorySeeder: inserted %d rows (total: %d) in %.2fs.', count($rows), Category::count(), $elapsed));
    }
  }
}
