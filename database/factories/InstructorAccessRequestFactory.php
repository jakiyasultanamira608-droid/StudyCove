<?php

namespace Database\Factories;

use App\Models\InstructorAccessRequest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<InstructorAccessRequest>
 */
class InstructorAccessRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'method' => InstructorAccessRequest::METHOD_LINK,
            'status' => InstructorAccessRequest::STATUS_PENDING,
            'attempts' => 0,
            'is_used' => false,
        ];
    }

    /**
     * An approved request whose invitation uses the given link token and code.
     */
    public function approved(string $token = 'test-token', string $code = '123456'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InstructorAccessRequest::STATUS_APPROVED,
            'code_hash' => Hash::make($code),
            'access_token' => InstructorAccessRequest::hashToken($token),
            'expires_at' => now()->addHours(InstructorAccessRequest::INVITATION_LIFETIME_HOURS),
            'decided_at' => now(),
        ]);
    }

    public function denied(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InstructorAccessRequest::STATUS_DENIED,
            'decided_at' => now(),
        ]);
    }
}
