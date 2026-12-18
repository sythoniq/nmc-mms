<?php

namespace Tests\Feature;

use App\Models\Machinery;
use App\Models\MaintenancePlan;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for Preventive Maintenance (calendar & operating-hour plans,
 * upcoming/overdue alerts, schedules, and work-order generation).
 */
class PreventiveMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_calendar_and_operating_hour_plans_and_evaluate_alerts(): void
    {
        $manager = User::factory()->create(['user_role' => 'manager']);
        $headers = $this->authHeaders($manager);

        $machine = Machinery::factory()->create([
            'asset_number' => 'AST-PM-01',
            'operating_hours' => 100,
        ]);

        // Calendar-based plan
        $calendarRes = $this->withHeaders($headers)
            ->postJson('/api/maintenance/AST-PM-01/plans', [
                'plan_name' => 'Monthly Safety Calibration',
                'schedule_type' => 'calendar',
                'interval_days' => 30,
                'lead_time_days' => 5,
            ]);

        $calendarRes->assertStatus(201)
            ->assertJsonPath('plan.schedule_type', 'calendar')
            ->assertJsonPath('plan.schedule_status.alert_status', 'scheduled');

        // Operating-hour-based plan
        $hoursRes = $this->withHeaders($headers)
            ->postJson('/api/maintenance/AST-PM-01/plans', [
                'plan_name' => '250-Hour Oil Change',
                'schedule_type' => 'operating_hours',
                'interval_hours' => 250,
                'lead_time_hours' => 20,
            ]);

        $hoursRes->assertStatus(201)
            ->assertJsonPath('plan.schedule_type', 'operating_hours')
            ->assertJsonPath('plan.next_due_hours', 350);

        // Add an overdue calendar plan and an upcoming operating-hour plan
        MaintenancePlan::factory()->create([
            'machinery_id' => $machine->id,
            'created_by' => $manager->user_id,
            'plan_name' => 'Overdue Belt Check',
            'schedule_type' => 'calendar',
            'interval_days' => 14,
            'next_due_date' => now()->subDays(2)->toDateString(),
            'is_active' => true,
        ]);

        MaintenancePlan::factory()->create([
            'machinery_id' => $machine->id,
            'created_by' => $manager->user_id,
            'plan_name' => 'Upcoming Bearing Greasing',
            'schedule_type' => 'operating_hours',
            'interval_hours' => 100,
            'next_due_hours' => 110,
            'lead_time_hours' => 15,
            'is_active' => true,
        ]);

        $alertsRes = $this->withHeaders($headers)->getJson('/api/maintenance/plans/alerts');
        $alertsRes->assertStatus(200)
            ->assertJsonPath('summary.overdue_count', 1)
            ->assertJsonPath('summary.upcoming_count', 1)
            ->assertJsonPath('overdue.0.plan_name', 'Overdue Belt Check')
            ->assertJsonPath('upcoming.0.plan_name', 'Upcoming Bearing Greasing');
    }

    public function test_completing_preventive_work_order_advances_plan_schedule(): void
    {
        $manager = User::factory()->create(['user_role' => 'manager']);
        $tech = User::factory()->create(['user_role' => 'technician']);

        $machine = Machinery::factory()->create([
            'asset_number' => 'AST-PM-02',
            'operating_hours' => 310,
        ]);

        $plan = MaintenancePlan::factory()->create([
            'machinery_id' => $machine->id,
            'created_by' => $manager->user_id,
            'plan_name' => '300-Hour Inspection',
            'schedule_type' => 'operating_hours',
            'interval_hours' => 300,
            'next_due_hours' => 300,
            'is_active' => true,
        ]);

        $woRes = $this->withHeaders($this->authHeaders($manager))
            ->postJson("/api/maintenance/plans/{$plan->id}/work-order", [
                'assigned_to' => $tech->user_id,
                'priority' => 'high',
            ]);

        $woRes->assertStatus(201)
            ->assertJsonPath('work_order.type', 'preventive')
            ->assertJsonPath('work_order.status', 'approved');

        $woId = $woRes->json('work_order.id');

        $this->withHeaders($this->authHeaders($tech))
            ->postJson("/api/maintenance/work-orders/{$woId}/start")
            ->assertStatus(200)
            ->assertJsonPath('work_order.status', 'in_progress');

        $this->withHeaders($this->authHeaders($tech))
            ->postJson("/api/maintenance/work-orders/{$woId}/complete", [
                'completion_notes' => 'Changed oil and inspected seals',
                'materials_used' => '5L Hydraulic Oil, 1x Filter',
            ])
            ->assertStatus(200)
            ->assertJsonPath('work_order.status', 'completed');

        $plan->refresh();
        $this->assertEquals(310.0, (float) $plan->last_performed_hours);
        $this->assertEquals(610.0, (float) $plan->next_due_hours);
        $this->assertEquals('operational', $machine->fresh()->status);
    }

    private function authHeaders(User $user): array
    {
        $token = JWT::encode([
            'sub' => $user->user_email,
            'role' => $user->user_role,
            'iat' => time(),
            'exp' => time() + 1800,
        ], (string) config('jwt.secret'), 'HS256');

        return ['Authorization' => 'Bearer ' . $token];
    }
}
