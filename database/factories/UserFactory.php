<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Identity\Support\RoleName;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'locale' => 'en',
            'remember_token' => Str::random(10),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    public function withRole(string $role): static
    {
        // Super Admins must have two-step login before they can open any page.
        return ($role === RoleName::SuperAdmin->value ? $this->withTwoStepLogin() : $this)
            ->afterCreating(fn (User $user) => $user->assignRole($role));
    }

    public function withTwoStepLogin(string $secret = 'JBSWY3DPEHPK3PXP'): static
    {
        return $this->state(fn () => ['app_authentication_secret' => $secret]);
    }

    public function withoutTwoStepLogin(): static
    {
        return $this->state(fn () => ['app_authentication_secret' => null]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
