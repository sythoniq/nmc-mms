<?php

namespace Database\Factories;

use App\Models\Machinery;
use App\Models\User;
use App\Models\MaintenancePlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenancePlan>
 */
class MaintenancePlanFactory extends Factory
{
	/**
		 * Define the model's default state.
		 *
		 * @return array<string, mixed>
		 */
	public function definition(): array
	{
		$scheduleType = fake()->randomElement([
			'calendar',
			'operating_hours',
		]);

		return [
			'machinery_id' => Machinery::factory(),
			'created_by' => User::factory(),
			'plan_name' => fake()->sentence(4),
			'description' => fake()->sentence(),
			'schedule_type' => $scheduleType,
			'interval_days' => fake()->numberBetween(1, 12),
			'interval_hours' => fake()->numberBetween(200, 500),
			'last_performed_date' => now()->subMonths(2),
			'next_due_date' => now()->addMonths(1),
			'next_due_hours' => null,
			'is_active' => true,       
		];
	}
}
