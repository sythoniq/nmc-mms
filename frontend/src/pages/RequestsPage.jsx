import { useCallback, useEffect, useState } from "react";
import { Link, useOutletContext } from "react-router";
import { apiFetch } from "../api/client.js";

function reqBadge(status) {
  if (status === "approved") return "badgeGreen";
  if (status === "rejected" || status === "cancelled") return "badgeRed";
  return "badgeYellow";
}

/**
 * Breakdown Reporting / Corrective Maintenance page (`/requests`).
 *
 * Lets any authenticated operator, technician, or manager report machine
 * breakdowns (optionally opening a downtime log right away), while managers
 * and admins can assign technicians, approve (auto-creating a corrective work
 * order), reject, or close requests with corrective action notes.
 */
export default function RequestsPage() {
  const { user } = useOutletContext();
  const [requests, setRequests] = useState([]);
  const [machines, setMachines] = useState([]);
  const [technicians, setTechnicians] = useState([]);
  const [statusFilter, setStatusFilter] = useState("");

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");

  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({
    asset_number: "",
    title: "",
    description: "",
    fault_category: "mechanical",
    priority: "medium",
    is_breakdown: true,
    log_downtime: false,
    affected_operations: "",
  });

  const [closingId, setClosingId] = useState(null);
  const [correctiveAction, setCorrectiveAction] = useState("");

  const canManage = ["admin", "manager"].includes(user?.user_role);
  const canExecute = ["admin", "manager", "technician"].includes(user?.user_role);
  const canReport = ["admin", "manager", "technician", "personnel"].includes(user?.user_role);
  const [reloadTick, setReloadTick] = useState(0);

  useEffect(() => {
    let alive = true;
    const qs = statusFilter ? `?status=${encodeURIComponent(statusFilter)}` : "";
    const calls = [apiFetch(`/maintenance/requests${qs}`), apiFetch("/machines")];
    if (canManage) calls.push(apiFetch("/users?role=technician"));

    Promise.all(calls)
      .then(([reqRes, machRes, techRes]) => {
        if (!alive) return;
        setRequests(reqRes.requests ?? []);
        setMachines(machRes.machines ?? []);
        if (techRes?.users) setTechnicians(techRes.users);
        setError("");
      })
      .catch((err) => {
        if (alive) setError(err.message || "Failed to load breakdown requests");
      })
      .finally(() => {
        if (alive) setLoading(false);
      });

    return () => {
      alive = false;
    };
  }, [statusFilter, canManage, reloadTick]);

  const loadData = useCallback(() => {
    setLoading(true);
    setReloadTick((t) => t + 1);
  }, []);

  async function handleSubmit(e) {
    e.preventDefault();
    setError("");
    setNotice("");
    try {
      const res = await apiFetch(`/maintenance/${encodeURIComponent(form.asset_number)}/requests`, {
        method: "POST",
        body: {
          title: form.title,
          description: form.description,
          fault_category: form.fault_category || null,
          priority: form.priority,
          is_breakdown: form.is_breakdown,
          log_downtime: form.log_downtime,
          affected_operations: form.affected_operations || null,
        },
      });
      setShowForm(false);
      setForm((f) => ({ ...f, title: "", description: "", affected_operations: "" }));
      setNotice(
        res.downtime_log
          ? "Breakdown reported and downtime log opened."
          : "Breakdown request submitted."
      );
      loadData();
    } catch (err) {
      setError(err.message || "Failed to submit breakdown request");
    }
  }

  async function handleAssign(requestId, technicianId) {
    if (!technicianId) return;
    setError("");
    setNotice("");
    try {
      await apiFetch(`/maintenance/requests/${requestId}/assign`, {
        method: "POST",
        body: { assigned_to: Number(technicianId) },
      });
      setNotice("Technician assigned.");
      loadData();
    } catch (err) {
      setError(err.message || "Failed to assign technician");
    }
  }

  async function handleApprove(requestId) {
    setError("");
    setNotice("");
    try {
      const res = await apiFetch(`/maintenance/requests/${requestId}/approve`, {
        method: "POST",
        body: { create_work_order: true },
      });
      setNotice(
        res.work_order
          ? `Request approved and work order ${res.work_order.work_order_number} created.`
          : "Request approved."
      );
      loadData();
    } catch (err) {
      setError(err.message || "Failed to approve request");
    }
  }

  async function handleReject(requestId) {
    const reason = window.prompt("Optional rejection reason:") ?? "";
    setError("");
    setNotice("");
    try {
      await apiFetch(`/maintenance/requests/${requestId}/reject`, {
        method: "POST",
        body: { rejection_reason: reason || null },
      });
      setNotice("Request rejected.");
      loadData();
    } catch (err) {
      setError(err.message || "Failed to reject request");
    }
  }

  async function handleClose(requestId) {
    if (!correctiveAction.trim()) {
      setError("Enter the corrective action taken before closing.");
      return;
    }
    setError("");
    setNotice("");
    try {
      await apiFetch(`/maintenance/requests/${requestId}/close`, {
        method: "POST",
        body: { corrective_action: correctiveAction.trim() },
      });
      setClosingId(null);
      setCorrectiveAction("");
      setNotice("Breakdown request closed.");
      loadData();
    } catch (err) {
      setError(err.message || "Failed to close request");
    }
  }

  async function handleDelete(requestId) {
    if (!window.confirm("Delete this maintenance request?")) return;
    setError("");
    setNotice("");
    try {
      await apiFetch(`/maintenance/requests/${requestId}`, { method: "DELETE" });
      setNotice("Request deleted.");
      loadData();
    } catch (err) {
      setError(err.message || "Failed to delete request");
    }
  }

  return (
    <div>
      <div className="pageHead">
        <div>
          <h1>Breakdown Reporting</h1>
          <p className="muted">Report machine faults, assign technicians, approve work, and log corrective actions.</p>
        </div>
        {canReport && (
          <button className="btn btnPrimary" onClick={() => setShowForm((v) => !v)}>
            {showForm ? "Cancel" : "+ Report Breakdown"}
          </button>
        )}
      </div>

      {error && <div className="errorBanner">{error}</div>}
      {notice && <div className="successBanner">{notice}</div>}

      {showForm && canReport && (
        <form className="card" onSubmit={handleSubmit}>
          <h2>Report Machine Breakdown / Fault</h2>
          <div className="formGrid">
            <div className="field">
              <label>Machine *</label>
              <select
                value={form.asset_number}
                onChange={(e) => setForm({ ...form, asset_number: e.target.value })}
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
              <label>Fault Title *</label>
              <input
                value={form.title}
                onChange={(e) => setForm({ ...form, title: e.target.value })}
                placeholder="e.g. Drive belt snapped"
                required
              />
            </div>
            <div className="field">
              <label>Fault Category</label>
              <select
                value={form.fault_category}
                onChange={(e) => setForm({ ...form, fault_category: e.target.value })}
              >
                <option value="mechanical">Mechanical</option>
                <option value="electrical">Electrical</option>
                <option value="hydraulic">Hydraulic</option>
                <option value="pneumatic">Pneumatic</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div className="field">
              <label>Priority</label>
              <select
                value={form.priority}
                onChange={(e) => setForm({ ...form, priority: e.target.value })}
              >
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="critical">Critical</option>
              </select>
            </div>
            <div className="field full">
              <label>Fault Description *</label>
              <textarea
                value={form.description}
                onChange={(e) => setForm({ ...form, description: e.target.value })}
                required
              />
            </div>
            <div className="field">
              <label>
                <input
                  type="checkbox"
                  checked={form.is_breakdown}
                  onChange={(e) => setForm({ ...form, is_breakdown: e.target.checked })}
                />{" "}
                Machine Breakdown
              </label>
              <label>
                <input
                  type="checkbox"
                  checked={form.log_downtime}
                  onChange={(e) => setForm({ ...form, log_downtime: e.target.checked })}
                />{" "}
                Start Downtime Log Now (marks machine out of service)
              </label>
            </div>
            {form.log_downtime && (
              <div className="field">
                <label>Affected Production Operations</label>
                <input
                  value={form.affected_operations}
                  onChange={(e) => setForm({ ...form, affected_operations: e.target.value })}
                  placeholder="e.g. Milling Line 1"
                />
              </div>
            )}
          </div>
          <div className="actions" style={{ marginTop: 12 }}>
            <button type="submit" className="btn btnPrimary">Submit Request</button>
          </div>
        </form>
      )}

      <div className="card">
        <div className="toolbar">
          <select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}>
            <option value="">All Statuses</option>
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
            <option value="cancelled">Cancelled</option>
          </select>
        </div>

        {loading ? (
          <p className="muted">Loading requests...</p>
        ) : requests.length === 0 ? (
          <p className="muted">No breakdown requests found.</p>
        ) : (
          <div className="tableWrap">
            <table className="table">
              <thead>
                <tr>
                  <th>Machine</th>
                  <th>Fault</th>
                  <th>Priority</th>
                  <th>Assigned To</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {requests.map((r) => (
                  <tr key={r.id}>
                    <td>
                      <Link to={`/machines/${r.machinery?.asset_number}`}>
                        {r.machinery?.asset_number}
                      </Link>
                    </td>
                    <td>
                      <strong>{r.title}</strong>
                      <div className="muted">{r.description}</div>
                      {r.corrective_action && (
                        <div className="muted">
                          <strong>Corrective Action:</strong> {r.corrective_action}
                        </div>
                      )}
                    </td>
                    <td>{r.priority}</td>
                    <td>
                      {canManage ? (
                        <select
                          value={r.assigned_to ?? ""}
                          onChange={(e) => handleAssign(r.id, e.target.value)}
                        >
                          <option value="">Unassigned</option>
                          {technicians.map((t) => (
                            <option key={t.user_id} value={t.user_id}>
                              {t.user_email}
                            </option>
                          ))}
                        </select>
                      ) : (
                        r.assignee?.user_email || "Unassigned"
                      )}
                    </td>
                    <td>
                      <span className={`badge ${reqBadge(r.status)}`}>{r.status}</span>
                      {r.closed_at && <div className="muted">Closed</div>}
                    </td>
                    <td>
                      <div className="actions">
                        {canManage && r.status === "pending" && (
                          <>
                            <button
                              className="btn btnSm btnSuccess"
                              onClick={() => handleApprove(r.id)}
                            >
                              Approve + WO
                            </button>
                            <button
                              className="btn btnSm btnDanger"
                              onClick={() => handleReject(r.id)}
                            >
                              Reject
                            </button>
                          </>
                        )}
                        {canExecute && !r.closed_at && r.status !== "rejected" && (
                          <button
                            className="btn btnSm btnPrimary"
                            onClick={() => setClosingId(r.id)}
                          >
                            Close
                          </button>
                        )}
                        {canManage && (
                          <button
                            className="btn btnSm btnDanger"
                            onClick={() => handleDelete(r.id)}
                          >
                            Delete
                          </button>
                        )}
                      </div>
                      {closingId === r.id && (
                        <div style={{ marginTop: 8, display: "flex", flexDirection: "column", gap: 6 }}>
                          <input
                            placeholder="Corrective action taken..."
                            value={correctiveAction}
                            onChange={(e) => setCorrectiveAction(e.target.value)}
                          />
                          <div className="actions">
                            <button
                              className="btn btnSm btnSuccess"
                              onClick={() => handleClose(r.id)}
                            >
                              Confirm Close
                            </button>
                            <button className="btn btnSm" onClick={() => setClosingId(null)}>
                              Cancel
                            </button>
                          </div>
                        </div>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>
    </div>
  );
}
