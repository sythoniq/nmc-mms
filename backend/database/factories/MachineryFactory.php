<?php

namespace Database\Factories;

use App\Models\Machinery;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Machinery>
 */
class MachineryFactory extends Factory
{
	/**
		 * Define the model's default state.
		 *
		 * @return array<string, mixed>
		 */
	public function definition(): array
	{
		return [
			'asset_number' => fake()->unique()->numerify('AST-#####'),
			'machinery_name' => fake()->words(2, true),
			'category' => fake()->word(),
			'manufacturer' => fake()->company(),
			'model' => fake()->bothify('??-####'),
			'serial_number' => fake()->unique()->bothify('SN-########'),
			'location' => fake()->city(),
			'installation_date' => fake()->date(),
			'status' => 'operational',
			'description' => fake()->sentence(),
		];
	}
}
