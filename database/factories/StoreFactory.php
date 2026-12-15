<?php
namespace Database\Factories;

use App\Models\Owner;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Store>
 */
class StoreFactory extends Factory
{
  protected $model = Store::class;

  protected static int $sequence = 0;

  /**
   * Sync owner store_id after a store is created through the factory.
   */
  public function configure(): static
  {
    return $this->afterCreating(function (Store $store) {
      Owner::where('id_owner', $store->owner_id)
        ->whereNull('store_id')
        ->update(['store_id' => $store->id_store]);
    });
  }

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    static::$sequence++;
    $seq = static::$sequence;
    $now = date('Y-m-d H:i:s');

    $names    = ['Adi', 'Agus', 'Ahmad', 'Andi', 'Budi', 'Citra', 'Dewi', 'Dimas', 'Eka', 'Fajar', 'Hadi', 'Indra', 'Maya', 'Putra', 'Raka', 'Rina', 'Sari', 'Surya', 'Wahyu', 'Yoga'];
    $suffixes = ['Official', 'Store', 'Shop', 'Direct', 'Outlet', 'Hub', 'Mart', 'Gallery'];
    $images   = [
      'https://images.unsplash.com/photo-1611186871348-b1ce696e52c9?w=800&q=80',
      'https://images.unsplash.com/photo-1610945265064-0e34e5519bbf?w=800&q=80',
      'https://images.unsplash.com/photo-1598327105666-5b89351aff97?w=800&q=80',
      'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?w=800&q=80',
      'https://images.unsplash.com/photo-1584992236310-6edddc08acff?w=800&q=80',
    ];

    $base_name = $names[array_rand($names)];
    $suffix    = $suffixes[array_rand($suffixes)];
    $tag       = getmypid() . '_' . $seq . '_' . strtolower(Str::random(3));

    return [
      'id_store' => Str::orderedUuid()->toString(),
      'name'     => "{$base_name} {$suffix} #{$seq}",
      'email' => 'store_' . $tag . '@laramerce.test',
      'phone_number' => '08' . str_pad(rand(1000000000, 9999999999), 10, '0', STR_PAD_LEFT),
      'description' => "Verified Laramerce merchant store #{$seq} providing curated items and fast dispatch.",
      'logo_path' => $images[array_rand($images)],
      'owner_id' => fn () => Owner::inRandomOrder()->value('id_owner') ?? Owner::factory()->state(['store_id' => null]),
      'created_at' => $now,
      'updated_at' => $now,
      'created_by' => 'seeder',
      'updated_by' => 'seeder',
    ];
  }
}
