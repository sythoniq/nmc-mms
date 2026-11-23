<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
	/**
		 * Define the model's default state.
		 *
		 * @return array<string, mixed>
		 */
	public function definition(): array
	{
		return [
			'user_email' => fake()->unique()->safeEmail(),
			'user_hash' => Hash::make('password'),
			'user_role' => fake()->randomElement([
				'admin',
				'manager',
				'technician',
				'personnel',
				'management',
			]),
		];
	}
}
