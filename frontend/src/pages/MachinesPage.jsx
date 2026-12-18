import { useCallback, useEffect, useState } from "react";
import { Link, useOutletContext, useSearchParams } from "react-router";
import { apiFetch } from "../api/client.js";

const EMPTY_FORM = {
  asset_number: "",
  machinery_name: "",
  category: "",
  manufacturer: "",
  model: "",
  serial_number: "",
  location: "",
  department: "",
  operating_hours: "0",
  acquisition_date: "",
  installation_date: "",
  status: "operational",
  description: "",
};

function statusBadge(status) {
  if (status === "operational") return "badgeGreen";
  if (status === "under_maintenance") return "badgeYellow";
  return "badgeRed";
}

/**
 * Machinery Register page (`/machines`).
 *
 * Supports searching/filtering machines by text, status, and department,
 * registering new machines (admin/manager), quick status updates, and
 * logging operating hours on any machine.
 */
export default function MachinesPage() {
  const { user } = useOutletContext();
  const [searchParams, setSearchParams] = useSearchParams();
  const [machines, setMachines] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [notice, setNotice] = useState("");

  const search = searchParams.get("search") ?? "";
  const [statusFilter, setStatusFilter] = useState("");
  const [departmentFilter, setDepartmentFilter] = useState("");
  const [reloadTick, setReloadTick] = useState(0);

  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState(EMPTY_FORM);
  const [hoursInput, setHoursInput] = useState({});

  const canManage = ["admin", "manager"].includes(user?.user_role);
  const canUpdateStatus = ["admin", "manager", "technician"].includes(user?.user_role);

  useEffect(() => {
    let alive = true;
    const params = new URLSearchParams();
    if (search.trim()) params.set("search", search.trim());
    if (statusFilter) params.set("status", statusFilter);
    if (departmentFilter.trim()) params.set("department", departmentFilter.trim());
    const qs = params.toString() ? `?${params.toString()}` : "";

    apiFetch(`/machines${qs}`)
      .then((data) => {
        if (!alive) return;
        setMachines(data.machines ?? []);
        setError("");
      })
      .catch((err) => {
        if (alive) setError(err.message || "Failed to load machines");
      })
      .finally(() => {
        if (alive) setLoading(false);
      });

    return () => {
      alive = false;
    };
  }, [search, statusFilter, departmentFilter, reloadTick]);

  const loadMachines = useCallback(() => {
    setLoading(true);
    setReloadTick((t) => t + 1);
  }, []);

  async function handleCreate(e) {
    e.preventDefault();
    setError("");
    setNotice("");
    try {
      const payload = {
        ...form,
        operating_hours: form.operating_hours === "" ? 0 : Number(form.operating_hours),
        category: form.category || null,
        manufacturer: form.manufacturer || null,
        model: form.model || null,
        serial_number: form.serial_number || null,
        location: form.location || null,
        department: form.department || null,
        acquisition_date: form.acquisition_date || null,
        installation_date: form.installation_date || null,
        description: form.description || null,
      };
      await apiFetch("/machines/new", { method: "POST", body: payload });
      setForm(EMPTY_FORM);
      setShowForm(false);
      setNotice("Machine registered successfully.");
      loadMachines();
    } catch (err) {
      setError(err.message || "Failed to register machine");
    }
  }

  async function handleStatusChange(assetNumber, status) {
    setError("");
    setNotice("");
    try {
      await apiFetch(`/machines/${encodeURIComponent(assetNumber)}/status`, {
        method: "PATCH",
        body: { status },
      });
      setNotice(`Updated status for ${assetNumber} to ${status.replaceAll("_", " ")}.`);
      loadMachines();
    } catch (err) {
      setError(err.message || "Failed to update status");
    }
  }

  async function handleLogHours(assetNumber) {
    const hrs = Number(hoursInput[assetNumber]);
    if (!hrs || hrs <= 0) {
      setError("Enter operating hours greater than 0.");
      return;
    }
    setError("");
    setNotice("");
    try {
      const res = await apiFetch(`/machines/${encodeURIComponent(assetNumber)}/hours`, {
        method: "POST",
        body: { hours: hrs },
      });
      setHoursInput((prev) => ({ ...prev, [assetNumber]: "" }));
      const alerts = res.triggered_alerts ?? [];
      setNotice(
        alerts.length > 0
          ? `Logged ${hrs} hrs on ${assetNumber}. ${alerts.length} preventive plan alert(s) triggered!`
          : `Logged ${hrs} hrs on ${assetNumber}.`
      );
      loadMachines();
    } catch (err) {
      setError(err.message || "Failed to log hours");
    }
  }

  async function handleDelete(assetNumber) {
    if (!window.confirm(`Delete machine ${assetNumber}?`)) return;
    setError("");
    setNotice("");
    try {
      await apiFetch(`/machines/${encodeURIComponent(assetNumber)}`, { method: "DELETE" });
      setNotice(`Deleted machine ${assetNumber}.`);
      loadMachines();
    } catch (err) {
      setError(err.message || "Failed to delete machine");
    }
  }

  return (
    <div>
      <div className="pageHead">
        <div>
          <h1>Machinery Register</h1>
          <p className="muted">Centralized inventory of NMC equipment, statuses, and operating-hour meters.</p>
        </div>
        {canManage && (
          <button className="btn btnPrimary" onClick={() => setShowForm((v) => !v)}>
            {showForm ? "Cancel" : "+ Register Machine"}
          </button>
        )}
      </div>

      {error && <div className="errorBanner">{error}</div>}
      {notice && <div className="successBanner">{notice}</div>}

      {showForm && canManage && (
        <form className="card" onSubmit={handleCreate}>
          <h2>Register New Machine</h2>
          <div className="formGrid">
            <div className="field">
              <label>Asset Number *</label>
              <input
                value={form.asset_number}
                onChange={(e) => setForm({ ...form, asset_number: e.target.value })}
                placeholder="e.g. NMC-CNC-001"
                required
              />
            </div>
            <div className="field">
              <label>Machine Name *</label>
              <input
                value={form.machinery_name}
                onChange={(e) => setForm({ ...form, machinery_name: e.target.value })}
                placeholder="e.g. 5-Axis CNC Mill"
                required
              />
            </div>
            <div className="field">
              <label>Department</label>
              <input
                value={form.department}
                onChange={(e) => setForm({ ...form, department: e.target.value })}
                placeholder="e.g. Milling"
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
              <label>Operating Hours</label>
              <input
                type="number"
                step="0.01"
                min="0"
                value={form.operating_hours}
                onChange={(e) => setForm({ ...form, operating_hours: e.target.value })}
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
            <button type="submit" className="btn btnPrimary">Save Machine</button>
          </div>
        </form>
      )}

      <div className="card">
        <div className="toolbar">
          <input
            type="search"
            placeholder="Search asset, name, serial..."
            value={search}
            onChange={(e) => {
              const v = e.target.value;
              setSearchParams(v ? { search: v } : {});
            }}
          />
          <select value={statusFilter} onChange={(e) => setStatusFilter(e.target.value)}>
            <option value="">All Statuses</option>
            <option value="operational">Operational</option>
            <option value="under_maintenance">Under Maintenance</option>
            <option value="out_of_service">Out of Service</option>
          </select>
          <input
            placeholder="Filter by department"
            value={departmentFilter}
            onChange={(e) => setDepartmentFilter(e.target.value)}
          />
        </div>

        {loading ? (
          <p className="muted">Loading machines...</p>
        ) : machines.length === 0 ? (
          <p className="muted">No machines found.</p>
        ) : (
          <div className="tableWrap">
            <table className="table">
              <thead>
                <tr>
                  <th>Asset No.</th>
                  <th>Name</th>
                  <th>Department / Location</th>
                  <th>Operating Hours</th>
                  <th>Status</th>
                  <th>Log Hours</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {machines.map((m) => (
                  <tr key={m.id}>
                    <td>
                      <Link to={`/machines/${encodeURIComponent(m.asset_number)}`}>
                        <strong>{m.asset_number}</strong>
                      </Link>
                    </td>
                    <td>
                      {m.machinery_name}
                      {m.manufacturer || m.model ? (
                        <div className="muted">{[m.manufacturer, m.model].filter(Boolean).join(" · ")}</div>
                      ) : null}
                    </td>
                    <td>{[m.department, m.location].filter(Boolean).join(" / ") || "-"}</td>
                    <td>{Number(m.operating_hours ?? 0).toFixed(2)} hrs</td>
                    <td>
                      {canUpdateStatus ? (
                        <select
                          value={m.status}
                          onChange={(e) => handleStatusChange(m.asset_number, e.target.value)}
                        >
                          <option value="operational">operational</option>
                          <option value="under_maintenance">under_maintenance</option>
                          <option value="out_of_service">out_of_service</option>
                        </select>
                      ) : (
                        <span className={`badge ${statusBadge(m.status)}`}>
                          {m.status.replaceAll("_", " ")}
                        </span>
                      )}
                    </td>
                    <td>
                      <div className="actions">
                        <input
                          type="number"
                          step="0.5"
                          min="0.01"
                          placeholder="+hrs"
                          style={{ width: 76, padding: "4px 6px" }}
                          value={hoursInput[m.asset_number] ?? ""}
                          onChange={(e) =>
                            setHoursInput((prev) => ({ ...prev, [m.asset_number]: e.target.value }))
                          }
                        />
                        <button
                          type="button"
                          className="btn btnSm"
                          onClick={() => handleLogHours(m.asset_number)}
                        >
                          Add
                        </button>
                      </div>
                    </td>
                    <td>
                      <div className="actions">
                        <Link
                          to={`/machines/${encodeURIComponent(m.asset_number)}`}
                          className="btn btnSm"
                        >
                          Details
                        </Link>
                        {canManage && (
                          <button
                            type="button"
                            className="btn btnSm btnDanger"
                            onClick={() => handleDelete(m.asset_number)}
                          >
                            Delete
                          </button>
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
  );
}
