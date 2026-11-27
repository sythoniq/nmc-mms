<?php

namespace Database\Factories;

use App\Models\Machinery;
use App\Models\MaintenanceRequest;
use App\Models\User;
use App\Models\MaintenanceWorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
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
		return [
			'work_order_number' => fake()->unique()->numerify('WO-#####'),
			'machinery_id' => Machinery::factory(),
			'maintenance_plan_id' => null,
			'maintenance_request_id' => MaintenanceRequest::factory(),
			'created_by' => User::factory(),
			'title' => fake()->sentence(4),
			'description' => fake()->paragraph(),
			'type' => fake()->randomElement([
				'preventive',
				'corrective',
			]),
			'priority' => fake()->randomElement([
				'low',
				'medium',
				'high',
				'critical',
			]),
			'status' => 'pending',
			'scheduled_at' => fake()->dateTimeBetween('now', '+1 month'),
			'started_at' => null,
			'completed_at' => null,
			'downtime_hours' => null,
			'notes' => fake()->optional()->sentence(),
		];
	}
}
