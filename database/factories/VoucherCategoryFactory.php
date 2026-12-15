<?php
namespace Database\Factories;

use App\Models\Category;
use App\Models\Voucher;
use App\Models\VoucherCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VoucherCategory>
 */
class VoucherCategoryFactory extends Factory
{
  protected $model = VoucherCategory::class;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    $now = date('Y-m-d H:i:s');

    return [
      'id_voucher_category' => Str::orderedUuid()->toString(),
      'voucher_id'          => fn()          => Voucher::inRandomOrder()->value('id_voucher') ?? Voucher::factory(),
      'category_id'         => fn()         => Category::inRandomOrder()->value('id_category') ?? Category::factory(),
      'created_at'          => $now,
      'updated_at'          => $now,
      'created_by'          => 'seeder',
      'updated_by'          => 'seeder',
    ];
  }
}
