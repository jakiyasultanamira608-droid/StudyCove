<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_id' => Course::factory()->approved(),
            'amount' => fake()->randomElement([500, 900, 1200, 1500]),
            'trx_id' => null,
            'order_ref' => 'ORD-'.Str::upper(Str::random(10)),
            'status' => Payment::STATUS_PENDING,
        ];
    }

    public function successful(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => Payment::STATUS_SUCCESS,
            'trx_id' => 'TRX'.Str::upper(Str::random(10)),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => Payment::STATUS_FAILED]);
    }
}
