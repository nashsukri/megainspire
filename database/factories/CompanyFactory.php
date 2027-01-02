<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Company> */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->company(), 'is_active' => true];
    }

    public function withMember(User $user, CompanyRole $role = CompanyRole::Member): static
    {
        return $this->afterCreating(fn (Company $company) => $company->members()->attach($user, ['role' => $role->value]));
    }
}
