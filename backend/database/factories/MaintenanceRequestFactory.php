<?php

namespace Database\Factories;

use App\Models\Machinery;
use App\Models\User;
use App\Models\MaintenanceRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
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
		return [
			'machinery_id' => Machinery::factory(),
			'reported_by' => User::factory(),
			'title' => fake()->sentence(4),
			'description' => fake()->paragraph(),
			'priority' => fake()->randomElement([
				'low',
				'medium',
				'high',
				'critical',
			]),
			'status' => 'pending',
			'reported_at' => fake()->dateTimeBetween('-1 month', 'now'),       
		];
	}
}
