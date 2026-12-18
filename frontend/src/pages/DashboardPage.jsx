import { useEffect, useState } from "react";
import { Link } from "react-router";
import { apiFetch } from "../api/client.js";

/**
 * Overview dashboard summarizing the four Phase 1 modules:
 * 1. Machinery Register counts (operational vs. under maintenance / out of service).
 * 2. Preventive Maintenance upcoming & overdue alerts.
 * 3. Pending breakdown requests & open work orders.
 * 4. Fleet availability percentage and recent downtime summary.
 */
export default function DashboardPage() {
  const [data, setData] = useState(null);
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    let alive = true;

    async function loadDashboard() {
      setLoading(true);
      setError("");
      try {
        const [machinesRes, alertsRes, requestsRes, workOrdersRes, downtimeRes] =
          await Promise.all([
            apiFetch("/machines"),
            apiFetch("/maintenance/plans/alerts"),
            apiFetch("/maintenance/requests"),
            apiFetch("/maintenance/work-orders"),
            apiFetch("/downtime/summary"),
          ]);

        if (!alive) return;
        setData({
          machines: machinesRes.machines ?? [],
          alerts: alertsRes,
          requests: requestsRes.requests ?? [],
          workOrders: workOrdersRes.work_orders ?? [],
          downtime: downtimeRes,
        });
      } catch (err) {
        if (alive) setError(err.message || "Failed to load dashboard data");
      } finally {
        if (alive) setLoading(false);
      }
    }

    loadDashboard();
    return () => {
      alive = false;
    };
  }, []);

  if (loading) return <p className="muted">Loading dashboard...</p>;
  if (error) return <div className="errorBanner">{error}</div>;
  if (!data) return null;

  const operationalCount = data.machines.filter((m) => m.status === "operational").length;
  const downMachinesCount = data.machines.length - operationalCount;
  const overduePlans = data.alerts?.overdue ?? [];
  const upcomingPlans = data.alerts?.upcoming ?? [];
  const pendingRequests = data.requests.filter((r) => r.status === "pending");
  const openWorkOrders = data.workOrders.filter((w) =>
    ["pending_approval", "approved", "in_progress"].includes(w.status)
  );
  const fleet = data.downtime?.fleet_summary;

  return (
    <div>
      <div className="pageHead">
        <div>
          <h1>Maintenance Dashboard</h1>
          <p className="muted">Live overview across machinery, preventive plans, breakdowns, and downtime.</p>
        </div>
        <div className="actions">
          <Link to="/requests" className="btn btnPrimary">Report Breakdown</Link>
          <Link to="/machines" className="btn">View Machines</Link>
        </div>
      </div>

      <div className="statGrid">
        <div className="statCard">
          <div className="statLabel">Registered Machines</div>
          <div className="statValue">{data.machines.length}</div>
          <div className="muted">{operationalCount} operational · {downMachinesCount} down/maint.</div>
        </div>
        <div className="statCard">
          <div className="statLabel">PM Alerts</div>
          <div className="statValue">{overduePlans.length + upcomingPlans.length}</div>
          <div className="muted">{overduePlans.length} overdue · {upcomingPlans.length} upcoming</div>
        </div>
        <div className="statCard">
          <div className="statLabel">Open Breakdowns / WOs</div>
          <div className="statValue">{pendingRequests.length} / {openWorkOrders.length}</div>
          <div className="muted">{pendingRequests.length} pending requests · {openWorkOrders.length} active WOs</div>
        </div>
        <div className="statCard">
          <div className="statLabel">Fleet Availability (30d)</div>
          <div className="statValue">{fleet?.availability_percentage ?? 100}%</div>
          <div className="muted">{fleet?.total_downtime_hours ?? 0} hrs total downtime</div>
        </div>
      </div>

      <div className="card">
        <div className="pageHead" style={{ marginBottom: 10 }}>
          <h2>Preventive Maintenance Alerts</h2>
          <Link to="/maintenance?tab=alerts" className="btn btnSm">Manage Plans</Link>
        </div>
        {overduePlans.length === 0 && upcomingPlans.length === 0 ? (
          <p className="muted">No overdue or upcoming preventive maintenance alerts.</p>
        ) : (
          <div className="tableWrap">
            <table className="table">
              <thead>
                <tr>
                  <th>Status</th>
                  <th>Machine</th>
                  <th>Plan</th>
                  <th>Type</th>
                  <th>Remaining</th>
                </tr>
              </thead>
              <tbody>
                {[...overduePlans, ...upcomingPlans].slice(0, 8).map((plan) => {
                  const st = plan.schedule_status;
                  return (
                    <tr key={plan.id}>
                      <td>
                        <span className={`badge ${st?.is_overdue ? "badgeRed" : "badgeYellow"}`}>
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
                          ? `${st?.remaining_days ?? "-"} days`
                          : `${st?.remaining_hours ?? "-"} hrs`}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        )}
      </div>

      <div className="card">
        <div className="pageHead" style={{ marginBottom: 10 }}>
          <h2>Pending Breakdown Requests</h2>
          <Link to="/requests" className="btn btnSm">All Requests</Link>
        </div>
        {pendingRequests.length === 0 ? (
          <p className="muted">No pending breakdown requests.</p>
        ) : (
          <div className="tableWrap">
            <table className="table">
              <thead>
                <tr>
                  <th>Machine</th>
                  <th>Title</th>
                  <th>Priority</th>
                  <th>Reported</th>
                </tr>
              </thead>
              <tbody>
                {pendingRequests.slice(0, 8).map((req) => (
                  <tr key={req.id}>
                    <td>
                      <Link to={`/machines/${req.machinery?.asset_number}`}>
                        {req.machinery?.asset_number}
                      </Link>
                    </td>
                    <td>{req.title}</td>
                    <td>
                      <span className={`badge ${req.priority === "critical" || req.priority === "high" ? "badgeRed" : "badgeYellow"}`}>
                        {req.priority}
                      </span>
                    </td>
                    <td>{req.reported_at ? new Date(req.reported_at).toLocaleString() : "-"}</td>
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
