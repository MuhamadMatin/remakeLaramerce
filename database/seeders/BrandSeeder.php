<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BrandSeeder extends Seeder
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

    $img_laptop_1 = 'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?w=400&q=80';
    $img_laptop_2 = 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=400&q=80';
    $img_laptop_3 = 'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=400&q=80';
    $img_phone_1  = 'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=400&q=80';
    $img_phone_2  = 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=400&q=80';
    $logos        = [$img_laptop_1, $img_laptop_2, $img_laptop_3, $img_phone_1, $img_phone_2];

    $core_brands = [
      ['name' => 'Apple', 'slug' => 'apple', 'image_path' => $img_laptop_1, 'description' => 'Consumer technology leader behind iPhone, MacBook, iPad, and mobile accessories.'],
      ['name' => 'Samsung', 'slug' => 'samsung', 'image_path' => $img_phone_1, 'description' => 'Global leader in Galaxy smartphones, Z Fold/Flip foldables, and Galaxy Book laptops.'],
      ['name' => 'Xiaomi', 'slug' => 'xiaomi', 'image_path' => $img_phone_2, 'description' => 'Flagship and value smartphones, Xiaomi Pad tablets, and Xiaomi Book laptops.'],
      ['name' => 'OPPO', 'slug' => 'oppo', 'image_path' => $img_phone_1, 'description' => 'Camera-centric smartphones, Find N foldable phones, and SuperVOOC fast charging.'],
      ['name' => 'Vivo', 'slug' => 'vivo', 'image_path' => $img_phone_2, 'description' => 'Imaging flagship smartphones across X-Series, V-Series, and mobile accessories.'],
      ['name' => 'Asus', 'slug' => 'asus', 'image_path' => $img_laptop_2, 'description' => 'Zenbook ultrabooks, Vivobook notebooks, ROG gaming laptops, and ROG Phone.'],
      ['name' => 'Lenovo', 'slug' => 'lenovo', 'image_path' => $img_laptop_1, 'description' => 'ThinkPad business laptops, Yoga convertibles, IdeaPad, and Legion gaming laptops.'],
      ['name' => 'HP', 'slug' => 'hp', 'image_path' => $img_laptop_3, 'description' => 'Spectre and Envy ultrabooks, Pavilion notebooks, and OMEN gaming laptops.'],
      ['name' => 'Dell', 'slug' => 'dell', 'image_path' => $img_laptop_2, 'description' => 'XPS ultrabooks, Inspiron and Latitude laptops, and Alienware gaming systems.'],
      ['name' => 'Acer', 'slug' => 'acer', 'image_path' => $img_laptop_3, 'description' => 'Swift ultrabooks, Aspire notebooks, Nitro and Predator gaming laptops.'],
    ];

    $existing_slugs = array_flip(Brand::withTrashed()->pluck('slug')->all());
    $now            = date('Y-m-d H:i:s');
    $rows           = [];

    foreach ($core_brands as $brand) {
      if (isset($existing_slugs[$brand['slug']])) {
        continue;
      }

      $existing_slugs[$brand['slug']] = true;
      $rows[]                         = [
        'id_brand'    => Str::orderedUuid()->toString(),
        'name'        => $brand['name'],
        'slug'        => $brand['slug'],
        'image_path'  => $brand['image_path'],
        'description' => $brand['description'],
        'created_at'  => $now,
        'updated_at'  => $now,
        'created_by'  => 'seeder',
        'updated_by'  => 'seeder',
      ];
    }

    $current_count = Brand::count() + count($rows);
    $remaining     = max(0, self::TOTAL - $current_count);

    $prefixes = [
      'Aether', 'Apex', 'Arc', 'Astra', 'Atlas', 'Aura', 'Axon', 'Byte', 'Chrono', 'Core',
      'Cyber', 'Delta', 'Dyna', 'Echo', 'Edge', 'Electro', 'Flux', 'Fusion', 'Halo', 'Hyper',
      'Ion', 'Kinetic', 'Lumen', 'Macro', 'Matrix', 'Meta', 'Micro', 'Nano', 'Neo', 'Nex',
      'Nova', 'Omni', 'Opti', 'Orbit', 'Peak', 'Pixel', 'Pulse', 'Quantum', 'Sigma', 'Solar',
      'Sonic', 'Spark', 'Spectra', 'Strata', 'Sync', 'Terra', 'Titan', 'Vector', 'Vertex', 'Zenith',
    ];
    $suffixes = [
      'Tech', 'Labs', 'Electronics', 'Systems', 'Digital', 'Mobile', 'Devices', 'Gear',
      'Works', 'Audio', 'Computing', 'Hardware', 'Industries', 'Studio', 'Connect',
    ];

    $seq = $current_count;
    for ($i = 0; $i < $remaining; $i++) {
      $seq++;
      $prefix = $prefixes[$i % count($prefixes)];
      $suffix = $suffixes[intdiv($i, count($prefixes)) % count($suffixes)];
      $name   = "{$prefix} {$suffix} {$seq}";
      $slug   = Str::slug($name);

      while (isset($existing_slugs[$slug])) {
        $seq++;
        $slug = Str::slug("{$prefix}-{$suffix}-{$seq}");
      }
      $existing_slugs[$slug] = true;

      $rows[] = [
        'id_brand'    => Str::orderedUuid()->toString(),
        'name'        => $name,
        'slug'        => $slug,
        'image_path'  => $logos[$i % count($logos)],
        'description' => "Official technology merchant brand {$name} specializing in consumer electronics and accessories.",
        'created_at'  => $now,
        'updated_at'  => $now,
        'created_by'  => 'seeder',
        'updated_by'  => 'seeder',
      ];
    }

    if (! empty($rows)) {
      DB::transaction(function () use ($rows) {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
          DB::table('brands')->insert($chunk);
        }
      });
    }

    $elapsed = round(microtime(true) - $started_at, 2);
    if ($this->command) {
      $this->command->info(sprintf('BrandSeeder: inserted %d rows (total: %d) in %.2fs.', count($rows), Brand::count(), $elapsed));
    }
  }
}
