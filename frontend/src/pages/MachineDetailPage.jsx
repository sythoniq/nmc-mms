import { useCallback, useEffect, useState } from "react";
import { Link, useOutletContext, useParams } from "react-router";
import { apiFetch } from "../api/client.js";

// Single Machine Detail page (`/machines/:assetNumber`).

export default function MachineDetailPage() {
  const { assetNumber } = useParams();
  const { user } = useOutletContext();
  const [machine, setMachine] = useState(null);
  const [availability, setAvailability] = useState(null);
  const [editing, setEditing] = useState(false);
  const [form, setForm] = useState({});
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");

  const canManage = ["admin", "manager"].includes(user?.user_role);

  const [reloadTick, setReloadTick] = useState(0);

  useEffect(() => {
    let alive = true;
    Promise.all([
      apiFetch(`/machines/${encodeURIComponent(assetNumber)}`),
      apiFetch(`/machines/${encodeURIComponent(assetNumber)}/availability`),
    ])
      .then(([machineRes, availRes]) => {
        if (!alive) return;
        const m = machineRes.machine;
        setMachine(m);
        setForm({
          machinery_name: m.machinery_name ?? "",
          category: m.category ?? "",
          manufacturer: m.manufacturer ?? "",
          model: m.model ?? "",
          serial_number: m.serial_number ?? "",
          location: m.location ?? "",
          department: m.department ?? "",
          acquisition_date: m.acquisition_date ? m.acquisition_date.slice(0, 10) : "",
          installation_date: m.installation_date ? m.installation_date.slice(0, 10) : "",
          status: m.status ?? "operational",
          description: m.description ?? "",
        });
        setAvailability(availRes.fleet_summary ?? null);
        setError("");
      })
      .catch((err) => {
        if (alive) setError(err.message || "Failed to load machine");
      })
      .finally(() => {
        if (alive) setLoading(false);
      });

    return () => {
      alive = false;
    };
  }, [assetNumber, reloadTick]);

  const loadDetail = useCallback(() => {
    setLoading(true);
    setReloadTick((t) => t + 1);
  }, []);

  async function handleSave(e) {
    e.preventDefault();
    setError("");
    setNotice("");
    try {
      await apiFetch(`/machines/${encodeURIComponent(assetNumber)}`, {
        method: "PATCH",
        body: {
          ...form,
          category: form.category || null,
          manufacturer: form.manufacturer || null,
          model: form.model || null,
          serial_number: form.serial_number || null,
          location: form.location || null,
          department: form.department || null,
          acquisition_date: form.acquisition_date || null,
          installation_date: form.installation_date || null,
          description: form.description || null,
        },
      });
      setEditing(false);
      setNotice("Machine details updated.");
      loadDetail();
    } catch (err) {
      setError(err.message || "Failed to update machine");
    }
  }

  if (loading) return <p className="muted">Loading machine details...</p>;
  if (error && !machine) return <div className="errorBanner">{error}</div>;
  if (!machine) return null;

  return (
    <div>
      <div className="pageHead">
        <div>
          <p className="muted">
            <Link to="/machines">&larr; Back to Machines</Link>
          </p>
          <h1>
            {machine.asset_number} — {machine.machinery_name}
          </h1>
        </div>
        {canManage && (
          <button className="btn btnPrimary" onClick={() => setEditing((v) => !v)}>
            {editing ? "Cancel Edit" : "Edit Machine"}
          </button>
        )}
      </div>

      {error && <div className="errorBanner">{error}</div>}
      {notice && <div className="successBanner">{notice}</div>}

      <div className="statGrid">
        <div className="statCard">
          <div className="statLabel">Status</div>
          <div className="statValue" style={{ fontSize: "1.2rem" }}>
            {machine.status.replaceAll("_", " ")}
          </div>
        </div>
        <div className="statCard">
          <div className="statLabel">Operating Hours</div>
          <div className="statValue">{Number(machine.operating_hours ?? 0).toFixed(2)}</div>
        </div>
        <div className="statCard">
          <div className="statLabel">30-Day Availability</div>
          <div className="statValue">{availability?.availability_percentage ?? 100}%</div>
        </div>
        <div className="statCard">
          <div className="statLabel">30-Day Downtime</div>
          <div className="statValue">{availability?.total_downtime_hours ?? 0} hrs</div>
        </div>
      </div>

      {editing ? (
        <form className="card" onSubmit={handleSave}>
          <h2>Edit Machine Details</h2>
          <div className="formGrid">
            <div className="field">
              <label>Machine Name *</label>
              <input
                value={form.machinery_name}
                onChange={(e) => setForm({ ...form, machinery_name: e.target.value })}
                required
              />
            </div>
            <div className="field">
              <label>Department</label>
              <input
                value={form.department}
                onChange={(e) => setForm({ ...form, department: e.target.value })}
              />
            </div>
            <div className="field">
              <label>Category</label>
              <input
                value={form.category}
                onChange={(e) => setForm({ ...form, category: e.target.value })}
              />
            </div>
            <div className="field">
              <label>Manufacturer</label>
              <input
                value={form.manufacturer}
                onChange={(e) => setForm({ ...form, manufacturer: e.target.value })}
              />
            </div>
            <div className="field">
              <label>Model</label>
              <input
                value={form.model}
                onChange={(e) => setForm({ ...form, model: e.target.value })}
              />
            </div>
            <div className="field">
              <label>Serial Number</label>
              <input
                value={form.serial_number}
                onChange={(e) => setForm({ ...form, serial_number: e.target.value })}
              />
            </div>
            <div className="field">
              <label>Location</label>
              <input
                value={form.location}
                onChange={(e) => setForm({ ...form, location: e.target.value })}
              />
            </div>
            <div className="field">
              <label>Acquisition Date</label>
              <input
                type="date"
                value={form.acquisition_date}
                onChange={(e) => setForm({ ...form, acquisition_date: e.target.value })}
              />
            </div>
            <div className="field">
              <label>Installation Date</label>
              <input
                type="date"
                value={form.installation_date}
                onChange={(e) => setForm({ ...form, installation_date: e.target.value })}
              />
            </div>
            <div className="field">
              <label>Status</label>
              <select
                value={form.status}
                onChange={(e) => setForm({ ...form, status: e.target.value })}
              >
                <option value="operational">Operational</option>
                <option value="under_maintenance">Under Maintenance</option>
                <option value="out_of_service">Out of Service</option>
              </select>
            </div>
            <div className="field full">
              <label>Description</label>
              <textarea
                value={form.description}
                onChange={(e) => setForm({ ...form, description: e.target.value })}
              />
            </div>
          </div>
          <div className="actions" style={{ marginTop: 12 }}>
            <button type="submit" className="btn btnPrimary">Save Changes</button>
          </div>
        </form>
      ) : (
        <div className="card">
          <h2>Machine Profile</h2>
          <div className="formGrid">
            <div><strong>Department:</strong> {machine.department || "-"}</div>
            <div><strong>Location:</strong> {machine.location || "-"}</div>
            <div><strong>Category:</strong> {machine.category || "-"}</div>
            <div><strong>Manufacturer:</strong> {machine.manufacturer || "-"}</div>
            <div><strong>Model:</strong> {machine.model || "-"}</div>
            <div><strong>Serial No.:</strong> {machine.serial_number || "-"}</div>
            <div><strong>Acquisition Date:</strong> {machine.acquisition_date?.slice(0, 10) || "-"}</div>
            <div><strong>Installation Date:</strong> {machine.installation_date?.slice(0, 10) || "-"}</div>
          </div>
          {machine.description && (
            <p style={{ marginTop: 12 }}><strong>Description:</strong> {machine.description}</p>
          )}
        </div>
      )}

      <div className="card">
        <h2>Preventive Maintenance Plans ({machine.maintenance_plans?.length ?? 0})</h2>
        {!machine.maintenance_plans?.length ? (
          <p className="muted">No preventive plans attached to this machine.</p>
        ) : (
          <div className="tableWrap">
            <table className="table">
              <thead>
                <tr>
                  <th>Plan</th>
                  <th>Schedule Type</th>
                  <th>Interval</th>
                  <th>Next Due</th>
                  <th>Active</th>
                </tr>
              </thead>
              <tbody>
                {machine.maintenance_plans.map((p) => (
                  <tr key={p.id}>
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
                    <td>{p.is_active ? "Yes" : "No"}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <div className="card">
        <h2>Recent Breakdown Requests ({machine.maintenance_requests?.length ?? 0})</h2>
        {!machine.maintenance_requests?.length ? (
          <p className="muted">No breakdown requests logged.</p>
        ) : (
          <div className="tableWrap">
            <table className="table">
              <thead>
                <tr>
                  <th>Title</th>
                  <th>Priority</th>
                  <th>Status</th>
                  <th>Reported At</th>
                </tr>
              </thead>
              <tbody>
                {machine.maintenance_requests.map((r) => (
                  <tr key={r.id}>
                    <td>{r.title}</td>
                    <td>{r.priority}</td>
                    <td>{r.status}</td>
                    <td>{r.reported_at ? new Date(r.reported_at).toLocaleString() : "-"}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <div className="card">
        <h2>Recent Downtime Logs ({machine.downtime_logs?.length ?? 0})</h2>
        {!machine.downtime_logs?.length ? (
          <p className="muted">No downtime recorded for this machine.</p>
        ) : (
          <div className="tableWrap">
            <table className="table">
              <thead>
                <tr>
                  <th>Type</th>
                  <th>Cause</th>
                  <th>Started</th>
                  <th>Restored</th>
                  <th>Duration</th>
                </tr>
              </thead>
              <tbody>
                {machine.downtime_logs.map((d) => (
                  <tr key={d.id}>
                    <td>{d.downtime_type}</td>
                    <td>{d.cause}</td>
                    <td>{new Date(d.started_at).toLocaleString()}</td>
                    <td>{d.ended_at ? new Date(d.ended_at).toLocaleString() : "Ongoing"}</td>
                    <td>{d.duration_minutes != null ? `${d.duration_minutes} mins` : "-"}</td>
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
