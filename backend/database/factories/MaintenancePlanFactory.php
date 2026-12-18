<?php

namespace Database\Factories;

use App\Models\Machinery;
use App\Models\MaintenancePlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for generating calendar-based and operating-hour-based Preventive Maintenance plans.
 *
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
            'interval_days' => $scheduleType === 'calendar' ? fake()->numberBetween(7, 90) : null,
            'next_due_date' => $scheduleType === 'calendar' ? now()->addDays(14)->toDateString() : null,
            'lead_time_days' => 7,
            'interval_hours' => $scheduleType === 'operating_hours' ? fake()->numberBetween(100, 500) : null,
            'next_due_hours' => $scheduleType === 'operating_hours' ? 500 : null,
            'lead_time_hours' => 24,
            'last_performed_date' => now()->subMonths(1)->toDateString(),
            'last_performed_hours' => null,
            'is_active' => true,
        ];
    }
}
