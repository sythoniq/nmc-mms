<?php

namespace Tests\Feature;

use App\Models\Machinery;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Feature tests for Downtime Reporting, restoration, and machine availability
 * calculations (Spec Section 3.6 & Page 6).
 */
class DowntimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_log_restore_and_compute_machine_availability_and_trends(): void
    {
        $operator = User::factory()->create(['user_role' => 'personnel']);
        $tech = User::factory()->create(['user_role' => 'technician']);

        $machine = Machinery::factory()->create([
            'asset_number' => 'AST-DT-01',
            'status' => 'operational',
        ]);

        // Log an ongoing downtime event starting 5 hours ago.
        $startedAt = now()->subHours(5);
        $createRes = $this->withHeaders($this->authHeaders($operator))
            ->postJson('/api/machines/AST-DT-01/downtime', [
                'downtime_type' => 'breakdown',
                'started_at' => $startedAt->toIso8601String(),
                'cause' => 'Hydraulic pump pressure loss',
                'affected_operations' => 'Press Line B',
            ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('downtime_log.duration_minutes', null);

        $this->assertEquals('out_of_service', $machine->fresh()->status);

        $logId = $createRes->json('downtime_log.id');

        // Restore the machine 2 hours after the breakdown started (= 120 minutes downtime).
        $endedAt = $startedAt->copy()->addHours(2);
        $restoreRes = $this->withHeaders($this->authHeaders($tech))
            ->postJson("/api/downtime/{$logId}/restore", [
                'ended_at' => $endedAt->toIso8601String(),
                'resolution_notes' => 'Replaced relief valve and bled air from hydraulic circuit.',
            ]);

        $restoreRes->assertStatus(200)
            ->assertJsonPath('downtime_log.duration_minutes', 120);

        $this->assertEquals('operational', $machine->fresh()->status);

        // Verify availability calculation against a 100-hour scheduled window:
        // (100 - 2) / 100 * 100 = 98.0% availability.
        $summaryRes = $this->withHeaders($this->authHeaders($tech))
            ->getJson('/api/machines/AST-DT-01/availability?scheduled_hours_per_machine=100');

        $summaryRes->assertStatus(200)
            ->assertJsonPath('fleet_summary.total_downtime_hours', 2)
            ->assertJsonPath('fleet_summary.availability_percentage', 98)
            ->assertJsonCount(1, 'daily_trends');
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
