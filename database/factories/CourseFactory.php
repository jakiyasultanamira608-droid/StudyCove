<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Course;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'course_code' => 'SC'.Str::upper(Str::random(8)),
            'title' => Str::title(fake()->words(3, true)),
            'description' => fake()->paragraph(),
            'category_id' => Category::factory(),
            'instructor_id' => User::factory()->instructor()->has(InstructorProfile::factory()),
            'price' => fake()->randomElement([0, 800, 1500]),
            'status' => Course::STATUS_PENDING,
        ];
    }

    /**
     * The creating instructor is always on the course's teaching team, as in CourseService::create().
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (Course $course) => $course->instructors()->syncWithoutDetaching([$course->instructor_id]));
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Course::STATUS_APPROVED]);
    }

    public function rejected(string $reason = 'Please add more lessons.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Course::STATUS_REJECTED,
            'rejection_reason' => $reason,
        ]);
    }
}
