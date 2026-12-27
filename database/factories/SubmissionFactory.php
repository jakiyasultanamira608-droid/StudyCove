<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Submission>
 */
class SubmissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assignment_id' => Assignment::factory(),
            'user_id' => User::factory(),
            'file_path' => Submission::FILE_DIRECTORY.'/'.Str::uuid().'/my-work.pdf',
            'grade' => null,
            'feedback' => null,
            'graded_at' => null,
            'submitted_at' => now(),
        ];
    }

    public function graded(float $grade = 85): static
    {
        return $this->state(fn (array $attributes): array => [
            'grade' => $grade,
            'feedback' => 'Good work.',
            'graded_at' => now(),
        ]);
    }
}
