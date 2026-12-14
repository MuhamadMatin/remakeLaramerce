<?php
namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
  /**
   * The name of the factory's corresponding model.
   *
   * @var string
   */
  protected $model = User::class;

  /**
   * The current password being used by the factory.
   */
  protected static ?string $password;

  /**
   * Define the model's default state.
   *
   * @return array<string, mixed>
   */
  public function definition(): array
  {
    $name          = fake()->name();
    $username      = strtolower(fake()->userName() . '_' . uniqid());
    $is_google     = fake()->boolean(30);
    $provider_auth = $is_google ? 'google' : 'email';
    $id_auth_user  = $is_google ? fake()->numerify('10#############') : null;
    $has_photo     = fake()->boolean(75);
    $photo         = $has_photo ? 'https://i.pravatar.cc/300?u=' . md5($username) : null;
    $customer_role = Role::where('slug', 'customer')->value('id_role');

    return [
      'id_user'           => strtotime(now()) . uniqid(),
      'role_id'           => $customer_role,
      'name'              => $name,
      'username'          => $username,
      'email'             => uniqid() . '_' . rand(100, 999) . '@example.com',
      'number_phone'      => '08' . fake()->numerify('##########'),
      'email_verified_at' => now(),
      'photo'             => $photo,
      'password'          => static::$password ??= Hash::make('password'),
      'provider_auth'     => $provider_auth,
      'id_auth_user'      => $id_auth_user,
      'remember_token'    => Str::random(10),
      'created_by'        => 'factory',
      'updated_by'        => 'factory',
      'deleted_by'        => null,
    ];
  }

  /**
   * Assign a specific role by slug.
   */
  public function with_role(string $role_slug): static
  {
    return $this->state(fn(array $attributes) => [
      'role_id' => Role::where('slug', $role_slug)->value('id_role'),
    ]);
  }

  /**
   * Assign the administrator role.
   */
  public function admin(): static
  {
    return $this->with_role('admin');
  }

  /**
   * Assign the owner role.
   */
  public function owner(): static
  {
    return $this->with_role('owner');
  }

  /**
   * Assign the staff role.
   */
  public function staff(): static
  {
    return $this->with_role('staff');
  }

  /**
   * Assign the customer role.
   */
  public function customer(): static
  {
    return $this->with_role('customer');
  }

  /**
   * Indicate that the model's email address should be unverified.
   */
  public function unverified(): static
  {
    return $this->state(fn(array $attributes) => [
      'email_verified_at' => null,
    ]);
  }

  /**
   * Indicate that the user authenticated with Google.
   */
  public function google(): static
  {
    return $this->state(fn(array $attributes) => [
      'provider_auth' => 'google',
      'id_auth_user'  => fake()->numerify('10#############'),
    ]);
  }

  /**
   * Indicate that the user authenticated with Email.
   */
  public function email(): static
  {
    return $this->state(fn(array $attributes) => [
      'provider_auth' => 'email',
      'id_auth_user'  => null,
    ]);
  }

  /**
   * Indicate that the user has a custom photo.
   */
  public function withPhoto(?string $photo_url = null): static
  {
    return $this->state(fn(array $attributes) => [
      'photo' => $photo_url ?? 'https://i.pravatar.cc/300?u=' . uniqid(),
    ]);
  }

  /**
   * Indicate that the user has no photo.
   */
  public function withoutPhoto(): static
  {
    return $this->state(fn(array $attributes) => [
      'photo' => null,
    ]);
  }
}
