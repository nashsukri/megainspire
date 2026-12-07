<?php

namespace Database\Factories;

use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Partners\Enums\ApplicantType;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Partner> */
class PartnerFactory extends Factory
{
    protected $model = Partner::class;

    public function definition(): array
    {
        return [
            'reference_no' => 'MI-PTN-'.now()->year.'-'.fake()->unique()->numerify('9####'),
            'applicant_type' => ApplicantType::Company,
            'name' => fake()->company(),
            'contact_person' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => '+60 1'.fake()->numerify('#-### ####'),
            'address' => fake()->streetAddress(),
            'state' => MalaysianState::Selangor,
            'coverage_areas' => [MalaysianState::Selangor->value, MalaysianState::KualaLumpur->value],
            'status' => PartnerStatus::PendingReview,
        ];
    }

    public function approved(bool $listed = true): static
    {
        return $this->state(fn () => [
            'status' => PartnerStatus::Approved,
            'approved_at' => now(),
            'public_listing_consent' => $listed,
            'is_publicly_listed' => $listed,
        ]);
    }
}
