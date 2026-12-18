<?php

namespace Database\Factories;

use App\Models\Machinery;
use App\Models\MaintenanceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for generating Breakdown / Corrective Maintenance requests.
 *
 * @extends Factory<MaintenanceRequest>
 */
class MaintenanceRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $reportedAt = fake()->dateTimeBetween('-1 month', 'now');

        return [
            'machinery_id' => Machinery::factory(),
            'reported_by' => User::factory(),
            'assigned_to' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'fault_category' => fake()->randomElement(['mechanical', 'electrical', 'hydraulic', 'pneumatic']),
            'is_breakdown' => true,
            'priority' => fake()->randomElement([
                'low',
                'medium',
                'high',
                'critical',
            ]),
            'status' => 'pending',
            'reported_at' => $reportedAt,
            'breakdown_occurred_at' => $reportedAt,
        ];
    }
}
