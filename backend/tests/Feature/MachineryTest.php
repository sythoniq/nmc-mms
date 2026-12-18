<?php

namespace Tests\Feature;

use App\Models\Machinery;
use App\Models\MaintenancePlan;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for the Machinery Register module (Spec Section 3.1).
 */
class MachineryTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_register_update_and_filter_machines(): void
    {
        $manager = User::factory()->create(['user_role' => 'manager']);
        $headers = $this->authHeaders($manager);

        $createResponse = $this->withHeaders($headers)->postJson('/api/machines/new', [
            'asset_number' => 'NMC-CNC-001',
            'machinery_name' => '5-Axis CNC Mill',
            'category' => 'CNC Machining',
            'manufacturer' => 'Haas',
            'model' => 'UMC-750',
            'serial_number' => 'SN-HAAS-9910',
            'location' => 'Bay 2',
            'department' => 'Precision Engineering',
            'operating_hours' => 120.5,
            'acquisition_date' => '2024-05-10',
            'installation_date' => '2024-06-01',
            'status' => 'operational',
            'description' => 'Primary aerospace milling unit',
        ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('machine.asset_number', 'NMC-CNC-001')
            ->assertJsonPath('machine.department', 'Precision Engineering');

        $this->withHeaders($headers)
            ->getJson('/api/machines?department=Precision+Engineering&search=Haas')
            ->assertStatus(200)
            ->assertJsonCount(1, 'machines');

        $this->withHeaders($headers)
            ->patchJson('/api/machines/NMC-CNC-001/status', ['status' => 'under_maintenance'])
            ->assertStatus(200)
            ->assertJsonPath('machine.status', 'under_maintenance');

        $this->assertDatabaseHas('machineries', [
            'asset_number' => 'NMC-CNC-001',
            'status' => 'under_maintenance',
        ]);

        $this->withHeaders($headers)
            ->patchJson('/api/machines/NMC-CNC-001', ['location' => 'Bay 4'])
            ->assertStatus(200)
            ->assertJsonPath('machine.location', 'Bay 4');
    }

    public function test_logging_operating_hours_surfaces_triggered_hour_plan_alerts(): void
    {
        $tech = User::factory()->create(['user_role' => 'technician']);
        $manager = User::factory()->create(['user_role' => 'manager']);

        $machine = Machinery::factory()->create([
            'asset_number' => 'NMC-COMP-01',
            'operating_hours' => 470,
        ]);

        MaintenancePlan::factory()->create([
            'machinery_id' => $machine->id,
            'created_by' => $manager->user_id,
            'plan_name' => '500-Hour Filter Replacement',
            'schedule_type' => 'operating_hours',
            'interval_days' => null,
            'next_due_date' => null,
            'interval_hours' => 500,
            'next_due_hours' => 500,
            'lead_time_hours' => 25,
            'is_active' => true,
        ]);

        $response = $this->withHeaders($this->authHeaders($tech))
            ->postJson('/api/machines/NMC-COMP-01/hours', ['hours' => 15]);

        $response->assertStatus(200)
            ->assertJsonPath('machine.operating_hours', 485)
            ->assertJsonCount(1, 'triggered_alerts')
            ->assertJsonPath('triggered_alerts.0.schedule_status.alert_status', 'upcoming');
    }

    public function test_personnel_cannot_create_or_delete_machines(): void
    {
        $personnel = User::factory()->create(['user_role' => 'personnel']);
        Machinery::factory()->create(['asset_number' => 'NMC-LATHE-01']);

        $this->withHeaders($this->authHeaders($personnel))
            ->postJson('/api/machines/new', [
                'asset_number' => 'NMC-LATHE-02',
                'machinery_name' => 'Manual Lathe',
            ])
            ->assertStatus(403);

        $this->withHeaders($this->authHeaders($personnel))
            ->deleteJson('/api/machines/NMC-LATHE-01')
            ->assertStatus(403);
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
