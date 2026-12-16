<?php

namespace Database\Factories;

use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InstructorProfile>
 */
class InstructorProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->state(['role' => 'instructor']),
            'qualification' => fake()->randomElement(['BSc in CSE', 'MSc in Data Science', 'BBA in Marketing']),
            'institution' => fake()->company(),
            'skills' => implode(', ', fake()->words(3)),
            'years_experience' => fake()->numberBetween(1, 15),
            'cv_file' => null,
            'status' => InstructorProfile::STATUS_APPROVED,
            'approved_at' => now(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InstructorProfile::STATUS_PENDING,
            'approved_at' => null,
        ]);
    }
}
