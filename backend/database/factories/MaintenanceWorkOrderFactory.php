<?php

namespace Database\Factories;

use App\Models\Machinery;
use App\Models\MaintenanceRequest;
use App\Models\MaintenanceWorkOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for generating Maintenance Work Orders aligned with the actual database columns.
 *
 * @extends Factory<MaintenanceWorkOrder>
 */
class MaintenanceWorkOrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $scheduledStart = now()->addDay();

        return [
            'work_order_number' => fake()->unique()->numerify('WO-#####'),
            'machinery_id' => Machinery::factory(),
            'maintenance_plan_id' => null,
            'maintenance_request_id' => MaintenanceRequest::factory(),
            'created_by' => User::factory(),
            'assigned_to' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'type' => 'corrective',
            'priority' => fake()->randomElement([
                'low',
                'medium',
                'high',
                'critical',
            ]),
            'status' => 'pending_approval',
            'scheduled_start' => $scheduledStart,
            'scheduled_end' => $scheduledStart->copy()->addHours(4),
            'started_at' => null,
            'completed_at' => null,
            'downtime_started_at' => null,
            'downtime_ended_at' => null,
            'completion_notes' => null,
            'materials_used' => null,
        ];
    }
}
