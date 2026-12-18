import { useCallback, useEffect, useState } from "react";
import { Link, useOutletContext } from "react-router";
import { apiFetch } from "../api/client.js";

/**
 * Downtime Reporting & Availability page (`/downtime`).
 *
 * Allows logging new machine downtime events, restoring ongoing stoppages with
 * resolution notes, and viewing machine availability percentages and daily
 * downtime trends from `/downtime/summary`.
 */
export default function DowntimePage() {
  const { user } = useOutletContext();
  const [logs, setLogs] = useState([]);
  const [machines, setMachines] = useState([]);
  const [summary, setSummary] = useState(null);
  const [ongoingFilter, setOngoingFilter] = useState("");

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");

  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState({
    asset_number: "",
    downtime_type: "breakdown",
    started_at: "",
    ended_at: "",
    cause: "",
    affected_operations: "",
    resolution_notes: "",
  });

  const [restoringId, setRestoringId] = useState(null);
  const [resolutionNotes, setResolutionNotes] = useState("");

  const canReport = ["admin", "manager", "technician", "personnel"].includes(user?.user_role);
  const canRestore = ["admin", "manager", "technician"].includes(user?.user_role);
  const canManage = ["admin", "manager"].includes(user?.user_role);
  const [reloadTick, setReloadTick] = useState(0);

  useEffect(() => {
    let alive = true;
    const qs = ongoingFilter !== "" ? `?ongoing=${ongoingFilter}` : "";

    Promise.all([
      apiFetch(`/downtime${qs}`),
      apiFetch("/downtime/summary"),
      apiFetch("/machines"),
    ])
      .then(([logsRes, summaryRes, machRes]) => {
        if (!alive) return;
        setLogs(logsRes.downtime_logs ?? []);
        setSummary(summaryRes);
        setMachines(machRes.machines ?? []);
        setError("");
      })
      .catch((err) => {
        if (alive) setError(err.message || "Failed to load downtime data");
      })
      .finally(() => {
        if (alive) setLoading(false);
      });

    return () => {
      alive = false;
    };
  }, [ongoingFilter, reloadTick]);

  const loadData = useCallback(() => {
    setLoading(true);
    setReloadTick((t) => t + 1);
  }, []);

  async function handleCreate(e) {
    e.preventDefault();
    setError("");
    setNotice("");
    try {
      await apiFetch(`/machines/${encodeURIComponent(form.asset_number)}/downtime`, {
        method: "POST",
        body: {
          downtime_type: form.downtime_type,
          started_at: form.started_at || null,
          ended_at: form.ended_at || null,
          cause: form.cause,
          affected_operations: form.affected_operations || null,
          resolution_notes: form.resolution_notes || null,
        },
      });
      setShowForm(false);
      setForm((f) => ({
        ...f,
        started_at: "",
        ended_at: "",
        cause: "",
        affected_operations: "",
        resolution_notes: "",
      }));
      setNotice("Downtime event recorded.");
      loadData();
    } catch (err) {
      setError(err.message || "Failed to record downtime");
    }
  }

  async function handleRestore(id) {
    setError("");
    setNotice("");
    try {
      await apiFetch(`/downtime/${id}/restore`, {
        method: "POST",
        body: { resolution_notes: resolutionNotes || null },
      });
      setRestoringId(null);
      setResolutionNotes("");
      setNotice("Machine restored and downtime duration calculated.");
      loadData();
    } catch (err) {
      setError(err.message || "Failed to restore downtime");
    }
  }

  async function handleDelete(id) {
    if (!window.confirm("Delete this downtime log?")) return;
    setError("");
    setNotice("");
    try {
      await apiFetch(`/downtime/${id}`, { method: "DELETE" });
      setNotice("Downtime log deleted.");
      loadData();
    } catch (err) {
      setError(err.message || "Failed to delete downtime log");
    }
  }

  const fleet = summary?.fleet_summary;

  return (
    <div>
      <div className="pageHead">
        <div>
          <h1>Downtime &amp; Availability</h1>
          <p className="muted">Track machine stoppages, restoration times, availability percentages, and trends.</p>
        </div>
        {canReport && (
          <button className="btn btnPrimary" onClick={() => setShowForm((v) => !v)}>
            {showForm ? "Cancel" : "+ Log Downtime"}
          </button>
        )}
      </div>

      {error && <div className="errorBanner">{error}</div>}
      {notice && <div className="successBanner">{notice}</div>}

      {fleet && (
        <div className="statGrid">
          <div className="statCard">
            <div className="statLabel">Fleet Availability (30d)</div>
            <div className="statValue">{fleet.availability_percentage}%</div>
          </div>
          <div className="statCard">
            <div className="statLabel">Total Downtime (30d)</div>
            <div className="statValue">{fleet.total_downtime_hours} hrs</div>
          </div>
          <div className="statCard">
            <div className="statLabel">Ongoing Stoppages</div>
            <div className="statValue">{fleet.ongoing_incidents}</div>
          </div>
          <div className="statCard">
            <div className="statLabel">Breakdown Incidents (30d)</div>
            <div className="statValue">{fleet.breakdown_incidents}</div>
          </div>
        </div>
      )}

      {showForm && canReport && (
        <form className="card" onSubmit={handleCreate}>
          <h2>Record Machine Downtime</h2>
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
              <label>Downtime Type</label>
              <select
                value={form.downtime_type}
                onChange={(e) => setForm({ ...form, downtime_type: e.target.value })}
              >
                <option value="breakdown">Breakdown</option>
                <option value="preventive_maintenance">Preventive Maintenance</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div className="field">
              <label>Started At (defaults to now)</label>
              <input
                type="datetime-local"
                value={form.started_at}
                onChange={(e) => setForm({ ...form, started_at: e.target.value })}
              />
            </div>
            <div className="field">
              <label>Restored At (leave blank if ongoing)</label>
              <input
                type="datetime-local"
                value={form.ended_at}
                onChange={(e) => setForm({ ...form, ended_at: e.target.value })}
              />
            </div>
            <div className="field">
              <label>Affected Operations</label>
              <input
                value={form.affected_operations}
                onChange={(e) => setForm({ ...form, affected_operations: e.target.value })}
                placeholder="e.g. Packaging Line B"
              />
            </div>
            <div className="field full">
              <label>Cause *</label>
              <textarea
                value={form.cause}
                onChange={(e) => setForm({ ...form, cause: e.target.value })}
                required
              />
            </div>
          </div>
          <div className="actions" style={{ marginTop: 12 }}>
            <button type="submit" className="btn btnPrimary">Save Downtime Log</button>
          </div>
        </form>
      )}

      <div className="card">
        <div className="toolbar">
          <h2 style={{ margin: 0, marginRight: "auto" }}>Downtime Logs</h2>
          <select value={ongoingFilter} onChange={(e) => setOngoingFilter(e.target.value)}>
            <option value="">All Logs</option>
            <option value="true">Ongoing Only</option>
            <option value="false">Restored Only</option>
          </select>
        </div>

        {loading ? (
          <p className="muted">Loading downtime logs...</p>
        ) : logs.length === 0 ? (
          <p className="muted">No downtime logs found.</p>
        ) : (
          <div className="tableWrap">
            <table className="table">
              <thead>
                <tr>
                  <th>Machine</th>
                  <th>Type</th>
                  <th>Cause &amp; Impact</th>
                  <th>Started</th>
                  <th>Restored</th>
                  <th>Duration</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {logs.map((log) => (
                  <tr key={log.id}>
                    <td>
                      <Link to={`/machines/${log.machinery?.asset_number}`}>
                        {log.machinery?.asset_number}
                      </Link>
                    </td>
                    <td>{log.downtime_type.replaceAll("_", " ")}</td>
                    <td>
                      <strong>{log.cause}</strong>
                      {log.affected_operations && (
                        <div className="muted">Affected: {log.affected_operations}</div>
                      )}
                      {log.resolution_notes && (
                        <div className="muted">Resolution: {log.resolution_notes}</div>
                      )}
                    </td>
                    <td>{new Date(log.started_at).toLocaleString()}</td>
                    <td>
                      {log.ended_at ? (
                        new Date(log.ended_at).toLocaleString()
                      ) : (
                        <span className="badge badgeRed">Ongoing</span>
                      )}
                    </td>
                    <td>{log.duration_minutes != null ? `${log.duration_minutes} mins` : "-"}</td>
                    <td>
                      <div className="actions">
                        {canRestore && !log.ended_at && (
                          <button
                            className="btn btnSm btnSuccess"
                            onClick={() => setRestoringId(log.id)}
                          >
                            Restore
                          </button>
                        )}
                        {canManage && (
                          <button
                            className="btn btnSm btnDanger"
                            onClick={() => handleDelete(log.id)}
                          >
                            Delete
                          </button>
                        )}
                      </div>
                      {restoringId === log.id && (
                        <div style={{ marginTop: 8, display: "flex", flexDirection: "column", gap: 6 }}>
                          <input
                            placeholder="Resolution notes..."
                            value={resolutionNotes}
                            onChange={(e) => setResolutionNotes(e.target.value)}
                          />
                          <div className="actions">
                            <button
                              className="btn btnSm btnSuccess"
                              onClick={() => handleRestore(log.id)}
                            >
                              Confirm Restore
                            </button>
                            <button className="btn btnSm" onClick={() => setRestoringId(null)}>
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

      {summary?.machines?.length > 0 && (
        <div className="card">
          <h2>Machine Availability (Last 30 Days)</h2>
          <div className="tableWrap">
            <table className="table">
              <thead>
                <tr>
                  <th>Machine</th>
                  <th>Department</th>
                  <th>Incidents</th>
                  <th>Downtime Hours</th>
                  <th>Availability</th>
                </tr>
              </thead>
              <tbody>
                {summary.machines.map((m) => (
                  <tr key={m.machinery_id}>
                    <td>
                      <Link to={`/machines/${m.asset_number}`}>{m.asset_number}</Link> — {m.machinery_name}
                    </td>
                    <td>{m.department || "-"}</td>
                    <td>{m.incident_count}</td>
                    <td>{m.downtime_hours} hrs</td>
                    <td>
                      <span
                        className={`badge ${
                          m.availability_percentage >= 95
                            ? "badgeGreen"
                            : m.availability_percentage >= 85
                            ? "badgeYellow"
                            : "badgeRed"
                        }`}
                      >
                        {m.availability_percentage}%
                      </span>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
