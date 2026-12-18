import { useCallback, useEffect, useState } from "react";
import { Link, useOutletContext, useSearchParams } from "react-router";
import { apiFetch } from "../api/client.js";

function alertBadge(status) {
  if (status === "overdue") return "badgeRed";
  if (status === "upcoming") return "badgeYellow";
  if (status === "scheduled") return "badgeGreen";
  return "";
}

function woStatusBadge(status) {
  if (status === "completed") return "badgeGreen";
  if (status === "in_progress" || status === "approved") return "badgeBlue";
  if (status === "rejected" || status === "cancelled") return "badgeRed";
  return "badgeYellow";
}

/**
 * Preventive Maintenance & Work Orders page (`/maintenance`).
 *
 * Groups three related tabs backed by `/maintenance/*`:
 * - `alerts`: upcoming & overdue plans + prioritized active schedule.
 * - `plans`: create/toggle/delete calendar and operating-hour plans.
 * - `work-orders`: create, approve/reject, start (with optional downtime),
 *   and complete preventive or corrective work orders.
 */
export default function MaintenancePage() {
  const { user } = useOutletContext();
  const [searchParams, setSearchParams] = useSearchParams();
  const activeTab = searchParams.get("tab") || "alerts";

  const [machines, setMachines] = useState([]);
  const [assignableUsers, setAssignableUsers] = useState([]);
  const [alerts, setAlerts] = useState({ overdue: [], upcoming: [], summary: {} });
  const [schedules, setSchedules] = useState([]);
  const [plans, setPlans] = useState([]);
  const [workOrders, setWorkOrders] = useState([]);

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");

  // Inline Create Work Order from Preventive Plan form (Alerts & Schedule tab)
  const [planWoTarget, setPlanWoTarget] = useState(null);
  const [planWoForm, setPlanWoForm] = useState({
    assigned_to: "",
    priority: "medium",
    scheduled_start: "",
    description: "",
  });

  // Create Preventive Plan form
  const [showPlanForm, setShowPlanForm] = useState(false);
  const [planForm, setPlanForm] = useState({
    asset_number: "",
    plan_name: "",
    description: "",
    schedule_type: "calendar",
    interval_days: "30",
    lead_time_days: "7",
    interval_hours: "250",
    lead_time_hours: "24",
  });

  // Create Work Order form
  const [showWoForm, setShowWoForm] = useState(false);
  const [woForm, setWoForm] = useState({
    asset_number: "",
    title: "",
    description: "",
    type: "preventive",
    priority: "medium",
    assigned_to: "",
    scheduled_start: "",
  });

  // Inline completion notes/materials state keyed by workOrder.id
  const [completingWoId, setCompletingWoId] = useState(null);
  const [completeNotes, setCompleteNotes] = useState({ completion_notes: "", materials_used: "" });

  const canManage = ["admin", "manager"].includes(user?.user_role);
  const canExecute = ["admin", "manager", "technician"].includes(user?.user_role);
  const [reloadTick, setReloadTick] = useState(0);

  useEffect(() => {
    let alive = true;
    const requests = [
      apiFetch("/machines"),
      apiFetch("/maintenance/plans/alerts"),
      apiFetch("/maintenance/schedules"),
      apiFetch("/maintenance/plans"),
      apiFetch("/maintenance/work-orders"),
    ];
    if (canManage) {
      requests.push(apiFetch("/users"));
    }

    Promise.all(requests)
      .then(([machinesRes, alertsRes, schedulesRes, plansRes, woRes, usersRes]) => {
        if (!alive) return;
        setMachines(machinesRes.machines ?? []);
        setAlerts(alertsRes);
        setSchedules(schedulesRes.schedules ?? []);
        setPlans(plansRes.plans ?? []);
        setWorkOrders(woRes.work_orders ?? []);
        if (usersRes?.users) {
          // Order technicians first so they appear at the top of assignment dropdowns.
          const roleOrder = { technician: 0, manager: 1, admin: 2, personnel: 3, management: 4 };
          const sorted = [...usersRes.users].sort(
            (a, b) => (roleOrder[a.user_role] ?? 9) - (roleOrder[b.user_role] ?? 9)
          );
          setAssignableUsers(sorted);
        }
        setError("");
      })
      .catch((err) => {
        if (alive) setError(err.message || "Failed to load maintenance data");
      })
      .finally(() => {
        if (alive) setLoading(false);
      });

    return () => {
      alive = false;
    };
  }, [canManage, reloadTick]);

  const loadAll = useCallback(() => {
    setLoading(true);
    setReloadTick((t) => t + 1);
  }, []);

  function setTab(tab) {
    setSearchParams({ tab });
  }

  async function handleCreatePlan(e) {
    e.preventDefault();
    setError("");
    setNotice("");
    try {
      const body = {
        plan_name: planForm.plan_name,
        description: planForm.description || null,
        schedule_type: planForm.schedule_type,
      };
      if (planForm.schedule_type === "calendar") {
        body.interval_days = Number(planForm.interval_days);
        body.lead_time_days = Number(planForm.lead_time_days);
      } else {
        body.interval_hours = Number(planForm.interval_hours);
        body.lead_time_hours = Number(planForm.lead_time_hours);
      }

      await apiFetch(`/maintenance/${encodeURIComponent(planForm.asset_number)}/plans`, {
        method: "POST",
        body,
      });
      setShowPlanForm(false);
      setPlanForm((p) => ({ ...p, plan_name: "", description: "" }));
      setNotice("Preventive maintenance plan created.");
      loadAll();
    } catch (err) {
      setError(err.message || "Failed to create plan");
    }
  }

  function openPlanWorkOrderForm(plan) {
    setPlanWoTarget(plan);
    setPlanWoForm({
      assigned_to: "",
      priority: "medium",
      scheduled_start: "",
      description: plan.description ?? "",
    });
  }

  async function handleGenerateWorkOrder(e) {
    e.preventDefault();
    if (!planWoTarget) return;
    setError("");
    setNotice("");
    try {
      const res = await apiFetch(`/maintenance/plans/${planWoTarget.id}/work-order`, {
        method: "POST",
        body: {
          auto_approve: true,
          assigned_to: planWoForm.assigned_to ? Number(planWoForm.assigned_to) : null,
          priority: planWoForm.priority,
          scheduled_start: planWoForm.scheduled_start || null,
          description: planWoForm.description || null,
        },
      });
      setPlanWoTarget(null);
      setNotice(`Created work order ${res.work_order?.work_order_number}.`);
      loadAll();
    } catch (err) {
      setError(err.message || "Failed to generate work order");
    }
  }

  async function handleMarkPlanCompleted(planId) {
    setError("");
    setNotice("");
    try {
      await apiFetch(`/maintenance/plans/${planId}/complete`, { method: "POST", body: {} });
      setNotice("Plan marked completed and next due target updated.");
      loadAll();
    } catch (err) {
      setError(err.message || "Failed to complete plan");
    }
  }

  async function handleTogglePlanActive(plan) {
    setError("");
    setNotice("");
    try {
      await apiFetch(`/maintenance/plans/${plan.id}`, {
        method: "PATCH",
        body: { is_active: !plan.is_active },
      });
      setNotice(`Plan ${plan.is_active ? "paused" : "activated"}.`);
      loadAll();
    } catch (err) {
      setError(err.message || "Failed to update plan");
    }
  }

  async function handleDeletePlan(planId) {
    if (!window.confirm("Delete this preventive maintenance plan?")) return;
    setError("");
    setNotice("");
    try {
      await apiFetch(`/maintenance/plans/${planId}`, { method: "DELETE" });
      setNotice("Plan deleted.");
      loadAll();
    } catch (err) {
      setError(err.message || "Failed to delete plan");
    }
  }

  async function handleCreateWorkOrder(e) {
    e.preventDefault();
    setError("");
    setNotice("");
    try {
      await apiFetch("/maintenance/work-orders", {
        method: "POST",
        body: {
          asset_number: woForm.asset_number,
          title: woForm.title,
          description: woForm.description || null,
          type: woForm.type,
          priority: woForm.priority,
          assigned_to: woForm.assigned_to ? Number(woForm.assigned_to) : null,
          scheduled_start: woForm.scheduled_start || null,
        },
      });
      setShowWoForm(false);
      setWoForm((w) => ({ ...w, title: "", description: "" }));
      setNotice("Work order created.");
      loadAll();
    } catch (err) {
      setError(err.message || "Failed to create work order");
    }
  }

  async function handleAssignWorkOrder(woId, assigneeId) {
    setError("");
    setNotice("");
    try {
      await apiFetch(`/maintenance/work-orders/${woId}`, {
        method: "PATCH",
        body: { assigned_to: assigneeId ? Number(assigneeId) : null },
      });
      setNotice(assigneeId ? "Work order assigned." : "Work order unassigned.");
      loadAll();
    } catch (err) {
      setError(err.message || "Failed to assign work order");
    }
  }

  async function handleWoAction(woId, action, body = {}) {
    setError("");
    setNotice("");
    try {
      await apiFetch(`/maintenance/work-orders/${woId}/${action}`, {
        method: "POST",
        body,
      });
      setNotice(`Work order ${action} succeeded.`);
      setCompletingWoId(null);
      setCompleteNotes({ completion_notes: "", materials_used: "" });
      loadAll();
    } catch (err) {
      setError(err.message || `Failed to ${action} work order`);
    }
  }

  return (
    <div>
      <div className="pageHead">
        <div>
          <h1>Preventive Maintenance &amp; Work Orders</h1>
          <p className="muted">Calendar &amp; operating-hour schedules, due alerts, and work-order execution.</p>
        </div>
        <div className="actions">
          {canManage && activeTab === "plans" && (
            <button className="btn btnPrimary" onClick={() => setShowPlanForm((v) => !v)}>
              {showPlanForm ? "Cancel" : "+ New Plan"}
            </button>
          )}
          {canManage && activeTab === "work-orders" && (
            <button className="btn btnPrimary" onClick={() => setShowWoForm((v) => !v)}>
              {showWoForm ? "Cancel" : "+ New Work Order"}
            </button>
          )}
        </div>
      </div>

      {error && <div className="errorBanner">{error}</div>}
      {notice && <div className="successBanner">{notice}</div>}

      <div className="tabs">
        <button
          className={`tabBtn ${activeTab === "alerts" ? "tabBtnActive" : ""}`}
          onClick={() => setTab("alerts")}
        >
          Alerts &amp; Schedule ({(alerts.summary?.overdue_count ?? 0) + (alerts.summary?.upcoming_count ?? 0)})
        </button>
        <button
          className={`tabBtn ${activeTab === "plans" ? "tabBtnActive" : ""}`}
          onClick={() => setTab("plans")}
        >
          Preventive Plans ({plans.length})
        </button>
        <button
          className={`tabBtn ${activeTab === "work-orders" ? "tabBtnActive" : ""}`}
          onClick={() => setTab("work-orders")}
        >
          Work Orders ({workOrders.length})
        </button>
      </div>

      {loading ? (
        <p className="muted">Loading maintenance records...</p>
      ) : (
        <>
          {activeTab === "alerts" && (
            <div>
              <div className="statGrid">
                <div className="statCard">
                  <div className="statLabel">Overdue Plans</div>
                  <div className="statValue">{alerts.summary?.overdue_count ?? 0}</div>
                </div>
                <div className="statCard">
                  <div className="statLabel">Upcoming Plans</div>
                  <div className="statValue">{alerts.summary?.upcoming_count ?? 0}</div>
                </div>
                <div className="statCard">
                  <div className="statLabel">Total Active Plans</div>
                  <div className="statValue">{alerts.summary?.total_active_plans ?? 0}</div>
                </div>
              </div>

              <div className="card">
                <h2>Active Preventive Schedule (Sorted by Urgency)</h2>
                {schedules.length === 0 ? (
                  <p className="muted">No active preventive maintenance plans.</p>
                ) : (
                  <div className="tableWrap">
                    <table className="table">
                      <thead>
                        <tr>
                          <th>Alert</th>
                          <th>Machine</th>
                          <th>Plan</th>
                          <th>Type</th>
                          <th>Due Target</th>
                          <th>Remaining</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody>
                        {schedules.map((plan) => {
                          const st = plan.schedule_status;
                          return (
                            <tr key={plan.id}>
                              <td>
                                <span className={`badge ${alertBadge(st?.alert_status)}`}>
                                  {st?.alert_status}
                                </span>
                              </td>
                              <td>
                                <Link to={`/machines/${plan.machinery?.asset_number}`}>
                                  {plan.machinery?.asset_number}
                                </Link>{" "}
                                - {plan.machinery?.machinery_name}
                              </td>
                              <td>{plan.plan_name}</td>
                              <td>{plan.schedule_type}</td>
                              <td>
                                {plan.schedule_type === "calendar"
                                  ? plan.next_due_date?.slice(0, 10) || "-"
                                  : `${plan.next_due_hours ?? "-"} hrs`}
                              </td>
                              <td>
                                {plan.schedule_type === "calendar"
                                  ? `${st?.remaining_days ?? "-"} days`
                                  : `${st?.remaining_hours ?? "-"} hrs`}
                              </td>
                              <td>
                                <div className="actions">
                                  {canManage && (
                                    <button
                                      className="btn btnSm btnPrimary"
                                      onClick={() => openPlanWorkOrderForm(plan)}
                                    >
                                      Create WO
                                    </button>
                                  )}
                                  {canExecute && (
                                    <button
                                      className="btn btnSm btnSuccess"
                                      onClick={() => handleMarkPlanCompleted(plan.id)}
                                    >
                                      Mark Done
                                    </button>
                                  )}
                                </div>
                              </td>
                            </tr>
                          );
                        })}
                      </tbody>
                    </table>
                  </div>
                )}
              </div>

              {planWoTarget && canManage && (
                <form className="card" onSubmit={handleGenerateWorkOrder}>
                  <div className="pageHead" style={{ marginBottom: 12 }}>
                    <h2>
                      Create Work Order — {planWoTarget.machinery?.asset_number} ({planWoTarget.plan_name})
                    </h2>
                    <button
                      type="button"
                      className="btn btnSm"
                      onClick={() => setPlanWoTarget(null)}
                    >
                      Cancel
                    </button>
                  </div>
                  <div className="formGrid">
                    <div className="field">
                      <label>Assign To User</label>
                      <select
                        value={planWoForm.assigned_to}
                        onChange={(e) => setPlanWoForm({ ...planWoForm, assigned_to: e.target.value })}
                      >
                        <option value="">Unassigned</option>
                        {assignableUsers.map((u) => (
                          <option key={u.user_id} value={u.user_id}>
                            {u.user_email} ({u.user_role})
                          </option>
                        ))}
                      </select>
                    </div>
                    <div className="field">
                      <label>Priority</label>
                      <select
                        value={planWoForm.priority}
                        onChange={(e) => setPlanWoForm({ ...planWoForm, priority: e.target.value })}
                      >
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                      </select>
                    </div>
                    <div className="field">
                      <label>Scheduled Start</label>
                      <input
                        type="datetime-local"
                        value={planWoForm.scheduled_start}
                        onChange={(e) => setPlanWoForm({ ...planWoForm, scheduled_start: e.target.value })}
                      />
                    </div>
                    <div className="field full">
                      <label>Description</label>
                      <textarea
                        value={planWoForm.description}
                        onChange={(e) => setPlanWoForm({ ...planWoForm, description: e.target.value })}
                      />
                    </div>
                  </div>
                  <div className="actions" style={{ marginTop: 12 }}>
                    <button type="submit" className="btn btnPrimary">Create Work Order</button>
                  </div>
                </form>
              )}
            </div>
          )}

          {activeTab === "plans" && (
            <div>
              {showPlanForm && canManage && (
                <form className="card" onSubmit={handleCreatePlan}>
                  <h2>New Preventive Maintenance Plan</h2>
                  <div className="formGrid">
                    <div className="field">
                      <label>Machine *</label>
                      <select
                        value={planForm.asset_number}
                        onChange={(e) => setPlanForm({ ...planForm, asset_number: e.target.value })}
                        required
                      >
                        <option value="">Select machine...</option>
                        {machines.map((m) => (
                          <option key={m.id} value={m.asset_number}>
                            {m.asset_number} — {m.machinery_name}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div className="field">
                      <label>Plan Name *</label>
                      <input
                        value={planForm.plan_name}
                        onChange={(e) => setPlanForm({ ...planForm, plan_name: e.target.value })}
                        placeholder="e.g. 250-Hour Oil Change"
                        required
                      />
                    </div>
                    <div className="field">
                      <label>Schedule Type *</label>
                      <select
                        value={planForm.schedule_type}
                        onChange={(e) => setPlanForm({ ...planForm, schedule_type: e.target.value })}
                      >
                        <option value="calendar">Calendar (Days)</option>
                        <option value="operating_hours">Operating Hours</option>
                      </select>
                    </div>
                    {planForm.schedule_type === "calendar" ? (
                      <>
                        <div className="field">
                          <label>Interval (Days) *</label>
                          <input
                            type="number"
                            min="1"
                            value={planForm.interval_days}
                            onChange={(e) => setPlanForm({ ...planForm, interval_days: e.target.value })}
                            required
                          />
                        </div>
                        <div className="field">
                          <label>Alert Lead Time (Days)</label>
                          <input
                            type="number"
                            min="0"
                            value={planForm.lead_time_days}
                            onChange={(e) => setPlanForm({ ...planForm, lead_time_days: e.target.value })}
                          />
                        </div>
                      </>
                    ) : (
                      <>
                        <div className="field">
                          <label>Interval (Operating Hours) *</label>
                          <input
                            type="number"
                            step="0.01"
                            min="0.01"
                            value={planForm.interval_hours}
                            onChange={(e) => setPlanForm({ ...planForm, interval_hours: e.target.value })}
                            required
                          />
                        </div>
                        <div className="field">
                          <label>Alert Lead Time (Hours)</label>
                          <input
                            type="number"
                            step="0.01"
                            min="0"
                            value={planForm.lead_time_hours}
                            onChange={(e) => setPlanForm({ ...planForm, lead_time_hours: e.target.value })}
                          />
                        </div>
                      </>
                    )}
                    <div className="field full">
                      <label>Description</label>
                      <textarea
                        value={planForm.description}
                        onChange={(e) => setPlanForm({ ...planForm, description: e.target.value })}
                      />
                    </div>
                  </div>
                  <div className="actions" style={{ marginTop: 12 }}>
                    <button type="submit" className="btn btnPrimary">Create Plan</button>
                  </div>
                </form>
              )}

              <div className="card">
                <h2>All Preventive Plans</h2>
                {plans.length === 0 ? (
                  <p className="muted">No preventive maintenance plans found.</p>
                ) : (
                  <div className="tableWrap">
                    <table className="table">
                      <thead>
                        <tr>
                          <th>Machine</th>
                          <th>Plan</th>
                          <th>Schedule</th>
                          <th>Interval</th>
                          <th>Next Due</th>
                          <th>Status</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody>
                        {plans.map((p) => (
                          <tr key={p.id}>
                            <td>{p.machinery?.asset_number}</td>
                            <td>{p.plan_name}</td>
                            <td>{p.schedule_type}</td>
                            <td>
                              {p.schedule_type === "calendar"
                                ? `${p.interval_days} days`
                                : `${p.interval_hours} hrs`}
                            </td>
                            <td>
                              {p.schedule_type === "calendar"
                                ? p.next_due_date?.slice(0, 10) || "-"
                                : `${p.next_due_hours ?? "-"} hrs`}
                            </td>
                            <td>
                              <span className={`badge ${alertBadge(p.schedule_status?.alert_status)}`}>
                                {p.schedule_status?.alert_status}
                              </span>
                            </td>
                            <td>
                              <div className="actions">
                                {canManage && (
                                  <>
                                    <button
                                      className="btn btnSm"
                                      onClick={() => handleTogglePlanActive(p)}
                                    >
                                      {p.is_active ? "Pause" : "Activate"}
                                    </button>
                                    <button
                                      className="btn btnSm btnDanger"
                                      onClick={() => handleDeletePlan(p.id)}
                                    >
                                      Delete
                                    </button>
                                  </>
                                )}
                              </div>
                            </td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
              </div>
            </div>
          )}

          {activeTab === "work-orders" && (
            <div>
              {showWoForm && canManage && (
                <form className="card" onSubmit={handleCreateWorkOrder}>
                  <h2>Create Maintenance Work Order</h2>
                  <div className="formGrid">
                    <div className="field">
                      <label>Machine *</label>
                      <select
                        value={woForm.asset_number}
                        onChange={(e) => setWoForm({ ...woForm, asset_number: e.target.value })}
                        required
                      >
                        <option value="">Select machine...</option>
                        {machines.map((m) => (
                          <option key={m.id} value={m.asset_number}>
                            {m.asset_number} — {m.machinery_name}
                          </option>
                        ))}
                      </select>
                    </div>
                    <div className="field">
                      <label>Title *</label>
                      <input
                        value={woForm.title}
                        onChange={(e) => setWoForm({ ...woForm, title: e.target.value })}
                        required
                      />
                    </div>
                    <div className="field">
                      <label>Type</label>
                      <select
                        value={woForm.type}
                        onChange={(e) => setWoForm({ ...woForm, type: e.target.value })}
                      >
                        <option value="preventive">Preventive</option>
                        <option value="corrective">Corrective</option>
                      </select>
                    </div>
                    <div className="field">
                      <label>Priority</label>
                      <select
                        value={woForm.priority}
                        onChange={(e) => setWoForm({ ...woForm, priority: e.target.value })}
                      >
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                      </select>
                    </div>
                    <div className="field">
                      <label>Assign To User</label>
                      <select
                        value={woForm.assigned_to}
                        onChange={(e) => setWoForm({ ...woForm, assigned_to: e.target.value })}
                      >
                        <option value="">Unassigned</option>
                        {assignableUsers.map((u) => (
                          <option key={u.user_id} value={u.user_id}>
                            {u.user_email} ({u.user_role})
                          </option>
                        ))}
                      </select>
                    </div>
                    <div className="field">
                      <label>Scheduled Start</label>
                      <input
                        type="datetime-local"
                        value={woForm.scheduled_start}
                        onChange={(e) => setWoForm({ ...woForm, scheduled_start: e.target.value })}
                      />
                    </div>
                    <div className="field full">
                      <label>Work Description</label>
                      <textarea
                        value={woForm.description}
                        onChange={(e) => setWoForm({ ...woForm, description: e.target.value })}
                      />
                    </div>
                  </div>
                  <div className="actions" style={{ marginTop: 12 }}>
                    <button type="submit" className="btn btnPrimary">Create Work Order</button>
                  </div>
                </form>
              )}

              <div className="card">
                <h2>Work Orders</h2>
                {workOrders.length === 0 ? (
                  <p className="muted">No work orders found.</p>
                ) : (
                  <div className="tableWrap">
                    <table className="table">
                      <thead>
                        <tr>
                          <th>WO #</th>
                          <th>Machine</th>
                          <th>Title</th>
                          <th>Type / Priority</th>
                          <th>Assignee</th>
                          <th>Status</th>
                          <th>Actions</th>
                        </tr>
                      </thead>
                      <tbody>
                        {workOrders.map((wo) => {
                          const isEditableWo = !["completed", "cancelled", "rejected"].includes(wo.status);
                          const assigneeMissingFromList =
                            wo.assignee &&
                            !assignableUsers.some((u) => Number(u.user_id) === Number(wo.assigned_to));

                          return (
                            <tr key={wo.id}>
                              <td className="nowrap"><strong>{wo.work_order_number}</strong></td>
                              <td className="nowrap">{wo.machinery?.asset_number}</td>
                              <td>
                                {wo.title}
                                {wo.materials_used && (
                                  <div className="muted">Materials: {wo.materials_used}</div>
                                )}
                              </td>
                              <td className="nowrap">{wo.type} · {wo.priority}</td>
                              <td>
                                {canManage && isEditableWo ? (
                                  <select
                                    aria-label={`Assign ${wo.work_order_number}`}
                                    value={wo.assigned_to ?? ""}
                                    onChange={(e) => handleAssignWorkOrder(wo.id, e.target.value)}
                                  >
                                    <option value="">Unassigned</option>
                                    {assigneeMissingFromList && (
                                      <option value={wo.assigned_to}>
                                        {wo.assignee.user_email}
                                      </option>
                                    )}
                                    {assignableUsers.map((u) => (
                                      <option key={u.user_id} value={u.user_id}>
                                        {u.user_email} ({u.user_role})
                                      </option>
                                    ))}
                                  </select>
                                ) : (
                                  <div className="actions" style={{ alignItems: "center" }}>
                                    <span>{wo.assignee?.user_email || "Unassigned"}</span>
                                    {canExecute &&
                                      isEditableWo &&
                                      Number(wo.assigned_to) !== Number(user?.user_id) && (
                                        <button
                                          type="button"
                                          className="btn btnSm"
                                          onClick={() => handleAssignWorkOrder(wo.id, user.user_id)}
                                        >
                                          Assign to me
                                        </button>
                                      )}
                                  </div>
                                )}
                              </td>
                              <td className="nowrap">
                                <span className={`badge ${woStatusBadge(wo.status)}`}>
                                  {wo.status.replaceAll("_", " ")}
                                </span>
                              </td>
                              <td>
                                <div className="actions">
                                  {canManage && wo.status === "pending_approval" && (
                                    <>
                                      <button
                                        className="btn btnSm btnSuccess"
                                        onClick={() => handleWoAction(wo.id, "approve")}
                                      >
                                        Approve
                                      </button>
                                      <button
                                        className="btn btnSm btnDanger"
                                        onClick={() => handleWoAction(wo.id, "reject")}
                                      >
                                        Reject
                                      </button>
                                    </>
                                  )}
                                  {canExecute && ["approved", "pending_approval"].includes(wo.status) && (
                                    <button
                                      className="btn btnSm btnPrimary"
                                      onClick={() =>
                                        handleWoAction(wo.id, "start", { record_downtime: true })
                                      }
                                    >
                                      Start
                                    </button>
                                  )}
                                  {canExecute && ["in_progress", "approved"].includes(wo.status) && (
                                    <button
                                      className="btn btnSm btnSuccess"
                                      onClick={() => setCompletingWoId(wo.id)}
                                    >
                                      Complete
                                    </button>
                                  )}
                                </div>
                                {completingWoId === wo.id && (
                                  <div style={{ marginTop: 8, display: "flex", flexDirection: "column", gap: 6 }}>
                                    <input
                                      placeholder="Completion notes"
                                      value={completeNotes.completion_notes}
                                      onChange={(e) =>
                                        setCompleteNotes({ ...completeNotes, completion_notes: e.target.value })
                                      }
                                    />
                                    <input
                                      placeholder="Materials used (e.g. 2x V-Belts)"
                                      value={completeNotes.materials_used}
                                      onChange={(e) =>
                                        setCompleteNotes({ ...completeNotes, materials_used: e.target.value })
                                      }
                                    />
                                    <div className="actions">
                                      <button
                                        className="btn btnSm btnSuccess"
                                        onClick={() => handleWoAction(wo.id, "complete", completeNotes)}
                                      >
                                        Confirm Complete
                                      </button>
                                      <button
                                        className="btn btnSm"
                                        onClick={() => setCompletingWoId(null)}
                                      >
                                        Cancel
                                      </button>
                                    </div>
                                  </div>
                                )}
                              </td>
                            </tr>
                          );
                        })}
                      </tbody>
                    </table>
                  </div>
                )}
              </div>
            </div>
          )}
        </>
      )}
    </div>
  );
}
