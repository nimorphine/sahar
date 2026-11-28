<?php

namespace Database\Factories;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = $this->faker->randomElement(['remote', 'daily_leave', 'hourly_leave', 'sick_leave']);
        $startDate = $this->faker->dateTimeBetween('-1 week', '+1 week');

        return [
            'user_id' => User::factory(),
            'type' => $type,
            'start_date' => $startDate,
            'end_date' => $startDate,
            'start_time' => $type === 'hourly_leave' ? '09:00' : null,
            'end_time' => $type === 'hourly_leave' ? '12:00' : null,
            'note' => $this->faker->optional()->sentence(),
            'status' => $type === 'remote' ? 'approved' : $this->faker->randomElement(['pending', 'approved', 'rejected']),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'approved',
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
        ]);
    }

    public function remote(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => 'remote',
            'status' => 'approved',
            'start_time' => null,
            'end_time' => null,
        ]);
    }
}
