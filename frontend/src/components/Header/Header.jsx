import { useEffect, useRef, useState } from "react";
import styles from "./header.module.css";

const NAV = [
	{ to: "/dashboard", label: "Dashboard", roles: ["admin", "manager", "technician", "personnel", "management"] },
	{ to: "/machines", label: "Machines", roles: ["admin", "manager", "technician", "personnel"] },
	{ to: "/maintenance", label: "Maintenance", roles: ["admin", "manager", "technician"] },
	{ to: "/requests", label: "Requests", roles: ["admin", "manager", "technician", "personnel"] },
	{ to: "/reports", label: "Reports", roles: ["admin", "manager", "management"] },
	{ to: "/users", label: "Users", roles: ["admin"] },
];

const ROLE_LABEL = {
	admin: "Admin",
	manager: "Manager",
	technician: "Technician",
	personnel: "Production",
	management: "Management",
};

function initials(name = "") {
	return name.trim().split(/\s+/).slice(0, 2).map((p) => p[0]).join("").toUpperCase() || "?";
}

export default function Header({ user, currentPath = "/", onSearch, onBell, onLogout }) {
	const [menuOpen, setMenuOpen] = useState(false);
	const [navOpen, setNavOpen] = useState(false);
	const [term, setTerm] = useState("");
	const menuRef = useRef(null);

	const items = NAV.filter((item) => item.roles.includes(user.role));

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
			<button
				className={styles.burger}
				aria-label="Toggle navigation"
				aria-expanded={navOpen}
				onClick={() => setNavOpen((v) => !v)}
			>
				<span /><span /><span />
			</button>

			<a className={styles.brand} href="/dashboard">
				<span className={styles.mark} aria-hidden="true" />
				<span className={styles.wordmark}>NMC MMS</span>
			</a>

			<nav
				className={`${styles.nav}${navOpen ? ` ${styles.isOpen}` : ""}`}
				aria-label="Main"
			>
				{items.map((item) => (
					<a
						key={item.to}
						href={item.to}
						className={styles.link}
						aria-current={currentPath === item.to ? "page" : undefined}
						onClick={() => setNavOpen(false)}
					>
						{item.label}
					</a>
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

			<button className={styles.bell} aria-label="Notifications" onClick={onBell}>
				<svg viewBox="0 0 24 24" aria-hidden="true">
					<path d="M12 3a5 5 0 0 0-5 5v3.6L5.4 15h13.2L17 11.6V8a5 5 0 0 0-5-5Zm0 17a2.5 2.5 0 0 0 2.4-2H9.6a2.5 2.5 0 0 0 2.4 2Z" />
				</svg>
				<span className={styles.badge}>3</span>
			</button>

			<div className={styles.user} ref={menuRef}>
				<button
					className={styles.avatar}
					aria-haspopup="menu"
					aria-expanded={menuOpen}
					onClick={() => setMenuOpen((v) => !v)}
				>
					{initials(user.name)}
				</button>

				{menuOpen && (
					<div className={styles.menu} role="menu">
						<div className={styles.menuHead}>
							<strong>{user.name}</strong>
							<span className={styles.chip}>
								{ROLE_LABEL[user.role]}
								{user.department ? ` · ${user.department}` : ""}
							</span>
						</div>
						<a href="/profile" role="menuitem" className={styles.menuItem}>Profile</a>
						<button role="menuitem" className={styles.menuItem} onClick={onLogout}>
							Sign out
						</button>
					</div>
				)}
			</div>
		</header>
	);
}
