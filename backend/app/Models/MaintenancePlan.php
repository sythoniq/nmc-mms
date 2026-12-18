<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Represents a Preventive Maintenance plan for a machine.
 *
 * Supports both scheduling modes required by the NMC MMS design specification:
 * - `calendar`: due every N `interval_days` (tracked via `next_due_date`).
 * - `operating_hours`: due every N `interval_hours` on the machine's meter
 *   (tracked via `next_due_hours` compared against `machinery.operating_hours`).
 */
class MaintenancePlan extends Model
{
	use HasFactory;

	protected $fillable = [
		'machinery_id',
		'plan_name',
		'description',
		'schedule_type',
		'interval_days',
		'next_due_date',
		'lead_time_days',
		'interval_hours',
		'next_due_hours',
		'lead_time_hours',
		'last_performed_date',
		'last_performed_hours',
		'is_active',
		'created_by',
	];

	protected $casts = [
		'interval_days' => 'integer',
		'lead_time_days' => 'integer',
		'interval_hours' => 'float',
		'next_due_hours' => 'float',
		'lead_time_hours' => 'float',
		'last_performed_hours' => 'float',
		'next_due_date' => 'date:Y-m-d',
		'last_performed_date' => 'date:Y-m-d',
		'is_active' => 'boolean',
	];

	/**
		 * The machine this preventive plan applies to.
		 */
	public function machinery(): BelongsTo
	{
		return $this->belongsTo(Machinery::class, 'machinery_id', 'id');
	}

	/**
		 * The user who created the preventive plan.
		 */
	public function creator(): BelongsTo
	{
		return $this->belongsTo(User::class, 'created_by', 'user_id');
	}

	/**
		 * Work orders generated from this preventive plan.
		 */
	public function workOrders(): HasMany
	{
		return $this->hasMany(MaintenanceWorkOrder::class, 'maintenance_plan_id', 'id');
	}

	/**
		 * Evaluate whether this plan is currently `inactive`, `overdue`, `upcoming`,
		 * or `scheduled`, along with how many days/hours remain before it is due.
		 *
		 * Negative remaining values indicate the plan is overdue by that amount.
		 */
	public function evaluateScheduleStatus(?Carbon $referenceDate = null): array
	{
		if (! $this->is_active) {
			return [
				'alert_status' => 'inactive',
				'is_overdue' => false,
				'is_upcoming' => false,
				'remaining_days' => null,
				'remaining_hours' => null,
			];
		}

		$today = ($referenceDate ?? now())->copy()->startOfDay();

		if ($this->schedule_type === 'calendar') {
			if (! $this->next_due_date) {
				return [
					'alert_status' => 'unscheduled',
					'is_overdue' => false,
					'is_upcoming' => false,
					'remaining_days' => null,
					'remaining_hours' => null,
				];
			}

			$dueDate = Carbon::parse($this->next_due_date)->startOfDay();
			$remainingDays = (int) $today->diffInDays($dueDate, false);
			$leadDays = $this->lead_time_days ?? 7;

			$isOverdue = $remainingDays < 0;
			$isUpcoming = ! $isOverdue && $remainingDays <= $leadDays;

			return [
				'alert_status' => $isOverdue ? 'overdue' : ($isUpcoming ? 'upcoming' : 'scheduled'),
				'is_overdue' => $isOverdue,
				'is_upcoming' => $isUpcoming,
				'remaining_days' => $remainingDays,
				'remaining_hours' => null,
			];
		}

		// Operating-hours evaluation compares the plan threshold against the machine's live hour meter.
		$currentHours = (float) ($this->machinery?->operating_hours ?? 0);
		if ($this->next_due_hours === null) {
			return [
				'alert_status' => 'unscheduled',
				'is_overdue' => false,
				'is_upcoming' => false,
				'remaining_days' => null,
				'remaining_hours' => null,
			];
		}

		$remainingHours = round((float) $this->next_due_hours - $currentHours, 2);
		$leadHours = (float) ($this->lead_time_hours ?? 24);

		$isOverdue = $remainingHours <= 0;
		$isUpcoming = ! $isOverdue && $remainingHours <= $leadHours;

		return [
			'alert_status' => $isOverdue ? 'overdue' : ($isUpcoming ? 'upcoming' : 'scheduled'),
			'is_overdue' => $isOverdue,
			'is_upcoming' => $isUpcoming,
			'remaining_days' => null,
			'remaining_hours' => $remainingHours,
		];
	}

	/**
		 * Advance the plan's last-performed tracking and compute the next due target
		 * after preventive maintenance has been completed.
		 */
	public function markPerformed(?Carbon $performedAt = null, ?float $machineHours = null): void
	{
		$performedDate = ($performedAt ?? now())->copy();
		$currentHours = $machineHours ?? (float) ($this->machinery?->operating_hours ?? 0);

		$this->last_performed_date = $performedDate->toDateString();
		$this->last_performed_hours = $currentHours;

		if ($this->schedule_type === 'calendar' && $this->interval_days) {
			$this->next_due_date = $performedDate->copy()->addDays($this->interval_days)->toDateString();
		} elseif ($this->schedule_type === 'operating_hours' && $this->interval_hours) {
			$this->next_due_hours = round($currentHours + (float) $this->interval_hours, 2);
		}

		$this->save();
	}
}
