import { useEffect, useState } from "react";
import { Navigate, Outlet, useLocation, useNavigate } from "react-router";
import { apiFetch, clearToken, getToken } from "./api/client.js";
import Header from "./components/Header/Header.jsx";
import { useCurrentUser } from "./hooks/useGetUser.js";

const PUBLIC_PATHS = ["/login", "/register"];

/**
 * Root application shell.
 *
 * Hydrates the authenticated user from `/user/me`, fetches the active
 * preventive maintenance alert badge count, protects private routes when no
 * valid JWT is present, and renders the shared Header + active page Outlet.
 */
export default function App() {
  const { user, loading, setUser, refreshUser } = useCurrentUser();
  const [alertCount, setAlertCount] = useState(0);
  const location = useLocation();
  const navigate = useNavigate();

  const isPublic = PUBLIC_PATHS.includes(location.pathname);

  useEffect(() => {
    if (!user) return;

    let alive = true;
    apiFetch("/maintenance/plans/alerts")
      .then((data) => {
        if (!alive) return;
        const overdue = data.summary?.overdue_count ?? 0;
        const upcoming = data.summary?.upcoming_count ?? 0;
        setAlertCount(overdue + upcoming);
      })
      .catch(() => {
        // Ignore badge fetch errors silently so navigation still works.
      });

    return () => {
      alive = false;
    };
  }, [user, location.pathname]);

  function handleLogout() {
    clearToken();
    setUser(null);
    navigate("/login");
  }

  function handleSearch(term) {
    navigate(`/machines?search=${encodeURIComponent(term)}`);
  }

  function handleBell() {
    navigate("/maintenance?tab=alerts");
  }

  if (loading) {
    return (
      <>
        <Header user={null} currentPath={location.pathname} />
        <main className="appMain">
          <p className="muted">Loading session...</p>
        </main>
      </>
    );
  }

  if (!user && !getToken() && !isPublic) {
    return <Navigate to="/login" replace />;
  }

  if (user && location.pathname === "/") {
    return <Navigate to="/dashboard" replace />;
  }

  return (
    <>
      <Header
        user={user}
        currentPath={location.pathname}
        alertCount={user ? alertCount : 0}
        onSearch={handleSearch}
        onBell={handleBell}
        onLogout={handleLogout}
      />
      <main className="appMain">
        <Outlet context={{ user, refreshUser }} />
      </main>
    </>
  );
}
