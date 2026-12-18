<?php

namespace Tests\Feature;

use App\Models\Machinery;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for Breakdown Reporting / Corrective Maintenance and Work Orders
 * (Spec Sections 3.3 & 3.4).
 */
class BreakdownAndWorkOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_end_to_end_breakdown_reporting_to_work_order_completion(): void
    {
        $operator = User::factory()->create(['user_role' => 'personnel']);
        $manager = User::factory()->create(['user_role' => 'manager']);
        $technician = User::factory()->create(['user_role' => 'technician']);

        $machine = Machinery::factory()->create([
            'asset_number' => 'AST-BRK-01',
            'status' => 'operational',
        ]);

        // 1. Operations personnel reports a breakdown and logs downtime immediately.
        $reportRes = $this->withHeaders($this->authHeaders($operator))
            ->postJson('/api/maintenance/AST-BRK-01/requests', [
                'title' => 'Main drive belt snapped',
                'description' => 'Machine stopped mid-run with loud snap in drive housing.',
                'fault_category' => 'mechanical',
                'priority' => 'critical',
                'is_breakdown' => true,
                'log_downtime' => true,
                'affected_operations' => 'Milling Line 1',
            ]);

        $reportRes->assertStatus(201)
            ->assertJsonPath('request.reported_by', $operator->user_id)
            ->assertJsonPath('request.status', 'pending')
            ->assertJsonPath('downtime_log.downtime_type', 'breakdown');

        $this->assertEquals('out_of_service', $machine->fresh()->status);

        $requestId = $reportRes->json('request.id');

        // 2. Manager approves the breakdown request and assigns a technician, auto-creating a work order.
        $approveRes = $this->withHeaders($this->authHeaders($manager))
            ->postJson("/api/maintenance/requests/{$requestId}/approve", [
                'assigned_to' => $technician->user_id,
                'create_work_order' => true,
            ]);

        $approveRes->assertStatus(200)
            ->assertJsonPath('request.status', 'approved')
            ->assertJsonPath('request.assigned_to', $technician->user_id)
            ->assertJsonPath('work_order.type', 'corrective')
            ->assertJsonPath('work_order.status', 'approved');

        $workOrderId = $approveRes->json('work_order.id');

        // 3. Technician starts and completes the corrective work order.
        $this->withHeaders($this->authHeaders($technician))
            ->postJson("/api/maintenance/work-orders/{$workOrderId}/start")
            ->assertStatus(200)
            ->assertJsonPath('work_order.status', 'in_progress');

        $completeRes = $this->withHeaders($this->authHeaders($technician))
            ->postJson("/api/maintenance/work-orders/{$workOrderId}/complete", [
                'completion_notes' => 'Replaced V-belt and tensioned pulley.',
                'materials_used' => '2x Gates B68 V-Belts',
            ]);

        $completeRes->assertStatus(200)
            ->assertJsonPath('work_order.status', 'completed')
            ->assertJsonPath('work_order.materials_used', '2x Gates B68 V-Belts');

        // Linked request should be closed with corrective action, and machine restored to operational.
        $this->assertDatabaseHas('maintenance_requests', [
            'id' => $requestId,
            'corrective_action' => 'Replaced V-belt and tensioned pulley.',
        ]);
        $this->assertNotNull($machine->fresh()->downtimeLogs()->first()->ended_at);
        $this->assertEquals('operational', $machine->fresh()->status);
    }

    public function test_personnel_cannot_approve_or_reject_requests(): void
    {
        $operator = User::factory()->create(['user_role' => 'personnel']);
        $machine = Machinery::factory()->create(['asset_number' => 'AST-BRK-02']);

        $reportRes = $this->withHeaders($this->authHeaders($operator))
            ->postJson('/api/maintenance/AST-BRK-02/requests', [
                'title' => 'Oil leak',
                'description' => 'Minor seepage at manifold',
            ]);

        $requestId = $reportRes->json('request.id');

        $this->withHeaders($this->authHeaders($operator))
            ->postJson("/api/maintenance/requests/{$requestId}/approve")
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
