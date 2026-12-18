<?php

namespace Database\Factories;

use App\Models\DowntimeLog;
use App\Models\Machinery;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for generating DowntimeLog records in tests and seeders.
 *
 * @extends Factory<DowntimeLog>
 */
class DowntimeLogFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startedAt = now()->subHours(4);
        $endedAt = now()->subHours(2);

        return [
            'machinery_id' => Machinery::factory(),
            'work_order_id' => null,
            'maintenance_request_id' => null,
            'reported_by' => User::factory(),
            'downtime_type' => 'breakdown',
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
            'duration_minutes' => 120,
            'cause' => fake()->sentence(),
            'affected_operations' => 'Line A Production',
            'resolution_notes' => fake()->optional()->sentence(),
        ];
    }
}
