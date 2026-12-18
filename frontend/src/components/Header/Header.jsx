import { useEffect, useRef, useState } from "react";
import { Link } from "react-router";
import styles from "./header.module.css";

/**
 * Top navigation bar for NMC MMS.
 *
 * Filters navigation links based on `user.user_role` from the backend RBAC
 * schema, shows the count of active preventive maintenance alerts on the bell
 * button, and provides machine search + user menu actions.
 */
const NAV = [
  { to: "/dashboard", label: "Dashboard", roles: ["admin", "manager", "technician", "personnel", "management"] },
  { to: "/machines", label: "Machines", roles: ["admin", "manager", "technician", "personnel", "management"] },
  { to: "/maintenance", label: "Maintenance", roles: ["admin", "manager", "technician", "management"] },
  { to: "/requests", label: "Breakdowns", roles: ["admin", "manager", "technician", "personnel", "management"] },
  { to: "/downtime", label: "Downtime", roles: ["admin", "manager", "technician", "personnel", "management"] },
  { to: "/users", label: "Users", roles: ["admin"] },
];

const ROLE_LABEL = {
  admin: "Admin",
  manager: "Manager",
  technician: "Technician",
  personnel: "Production",
  management: "Management",
};

function initialsFromEmail(email = "") {
  const local = email.split("@")[0] || "";
  const parts = local.split(/[._-]+/).filter(Boolean);
  if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
  return local.slice(0, 2).toUpperCase() || "?";
}

export default function Header({ user, currentPath = "/", alertCount = 0, onSearch, onBell, onLogout }) {
  const [menuOpen, setMenuOpen] = useState(false);
  const [navOpen, setNavOpen] = useState(false);
  const [term, setTerm] = useState("");
  const menuRef = useRef(null);

  const items = user ? NAV.filter((item) => item.roles.includes(user.user_role)) : [];

  useEffect(() => {
    function onDocClick(event) {
      if (menuRef.current && !menuRef.current.contains(event.target)) setMenuOpen(false);
    }
    function onKeyDown(event) {
      if (event.key === "Escape") {
        setMenuOpen(false);
        setNavOpen(false);
      }
    }
    document.addEventListener("mousedown", onDocClick);
    document.addEventListener("keydown", onKeyDown);
    return () => {
      document.removeEventListener("mousedown", onDocClick);
      document.removeEventListener("keydown", onKeyDown);
    };
  }, []);

  function submitSearch(event) {
    event.preventDefault();
    const value = term.trim();
    if (value) onSearch?.(value);
  }

  return (
    <header className={styles.hdr}>
      {user && (
        <button
          className={styles.burger}
          aria-label="Toggle navigation"
          aria-expanded={navOpen}
          onClick={() => setNavOpen((v) => !v)}
        >
          <span />
          <span />
          <span />
        </button>
      )}

      <Link className={styles.brand} to={user ? "/dashboard" : "/login"}>
        <span className={styles.mark} aria-hidden="true" />
        <span className={styles.wordmark}>NMC MMS</span>
      </Link>

      {user ? (
        <>
          <nav className={`${styles.nav}${navOpen ? ` ${styles.isOpen}` : ""}`} aria-label="Main">
            {items.map((item) => (
              <Link
                key={item.to}
                to={item.to}
                className={styles.link}
                aria-current={currentPath.startsWith(item.to) ? "page" : undefined}
                onClick={() => setNavOpen(false)}
              >
                {item.label}
              </Link>
            ))}
          </nav>

          <form className={styles.search} role="search" onSubmit={submitSearch}>
            <input
              type="search"
              value={term}
              onChange={(e) => setTerm(e.target.value)}
              placeholder="Asset no. or machine"
              aria-label="Search machines"
            />
          </form>

          <button className={styles.bell} aria-label="Maintenance alerts" onClick={onBell}>
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M12 3a5 5 0 0 0-5 5v3.6L5.4 15h13.2L17 11.6V8a5 5 0 0 0-5-5Zm0 17a2.5 2.5 0 0 0 2.4-2H9.6a2.5 2.5 0 0 0 2.4 2Z" />
            </svg>
            {alertCount > 0 && <span className={styles.badge}>{alertCount}</span>}
          </button>

          <div className={styles.user} ref={menuRef}>
            <button
              className={styles.avatar}
              aria-haspopup="menu"
              aria-expanded={menuOpen}
              onClick={() => setMenuOpen((v) => !v)}
            >
              {initialsFromEmail(user.user_email)}
            </button>

            {menuOpen && (
              <div className={styles.menu} role="menu">
                <div className={styles.menuHead}>
                  <strong>{user.user_email}</strong>
                  <span className={styles.chip}>{ROLE_LABEL[user.user_role] ?? user.user_role}</span>
                </div>
                <button
                  role="menuitem"
                  className={styles.menuItem}
                  onClick={() => {
                    setMenuOpen(false);
                    onLogout?.();
                  }}
                >
                  Sign out
                </button>
              </div>
            )}
          </div>
        </>
      ) : (
        <div className={styles.nav} style={{ marginLeft: "auto" }}>
          <Link to="/login" className={styles.link}>Login</Link>
          <Link to="/register" className={styles.link}>Register</Link>
        </div>
      )}
    </header>
  );
}
