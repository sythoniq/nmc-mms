import { useCallback, useEffect, useState } from "react";
import { useOutletContext, Link } from "react-router";
import { apiFetch } from "../api/client.js";

const ROLES = ["admin", "manager", "technician", "personnel", "management"];
const EMPTY_FORM = { user_email: "", user_password: "", user_role: "personnel" }

/**
 * Simple System Administrator page (`/users`) for viewing registered users
 * and updating their RBAC roles via `PATCH /users/:user_id/role`.
 */
export default function UsersPage() {
	const { user } = useOutletContext();
	const [users, setUsers] = useState([]);
	const [loading, setLoading] = useState(true);
	const [error, setError] = useState("");
	const [notice, setNotice] = useState("");
	const [showForm, setShowForm] = useState(false)
	const [form, setForm] = useState(EMPTY_FORM)

	const [reloadTick, setReloadTick] = useState(0);

	useEffect(() => {
		let alive = true;
		apiFetch("/users")
			.then((data) => {
				if (!alive) return;
				setUsers(data.users ?? []);
				setError("");
			})
			.catch((err) => {
				if (alive) setError(err.message || "Failed to load users");
			})
			.finally(() => {
				if (alive) setLoading(false);
			});

		return () => {
			alive = false;
		};
	}, [reloadTick]);

	const loadUsers = useCallback(() => {
		setLoading(true);
		setReloadTick((t) => t + 1);
	}, []);

	async function handleRoleChange(userId, newRole) {
		setError("");
		setNotice("");
		try {
			await apiFetch(`/users/${userId}/role`, {
				method: "PATCH",
				body: { user_role: newRole },
			});
			setNotice("User role updated.");
			loadUsers();
		} catch (err) {
			setError(err.message || "Failed to update role");
		}
	}

	async function handleNewUser(e) {
		e.preventDefault()
		try {
			const payload = {
				user_email: form.user_email,
				user_password: form.user_password,
				user_role: form.user_role
			}
			await apiFetch('/user/register', { method: "POST", body: payload });
			setForm(EMPTY_FORM);
			setShowForm(false);
			setNotice("User added successfully.");
			loadUsers();
		} catch(err) {
			setError(err.message || "Failed to add new user")
		}
	}

	if (user?.user_role !== "admin") {
		return <div className="errorBanner">Only System Administrators can manage users.</div>;
	}

	return (
		<div>
			<div className="pageHead">
				<div>
					<h1>User Management</h1>
					<p className="muted">Assign system roles for NMC staff.</p>
				</div>
				<button className="btn btnPrimary" onClick={() => setShowForm((v) => !v)}>{showForm ? "Cancel" : "+Add User"}</button>
			</div>

			{error && <div className="errorBanner">{error}</div>}
			{notice && <div className="successBanner">{notice}</div>}

			{showForm && (
				<form className="card" onSubmit={handleNewUser}>
					<h2>Add New User</h2>
					<div className="formGrid">
						<div className="field">
							<label>User Email *</label>
							<input 
								type="email"
								value={form.user_email} 
								onChange={(e) => setForm({...form, user_email: e.target.value})} 
								placeholder="e.g. john.doe@nmc.go.ke" 
								required 
							/>
						</div>
						<div className="field">
							<label>User Password *</label>
							<input
								type="password"
								value={form.user_password}
								onChange={(e) => setForm({...form, user_password: e.target.value})}
								placeholder="Password (min. 8 characters)"
								required
							/>
						</div>
						<div className="field">
							<label>Role</label>
							<select
								value={form.user_role}
								onChange={(e) => setForm({ ...form, user_role: e.target.value })}
							>
								<option value="admin">Admin</option>
								<option value="manager">Manager</option>
								<option value="technician">Technician</option>
								<option value="Personnel">Personnel</option>
								<option value="Management">Management</option>
							</select>
						</div>
					</div>
					<div className="actions" style={{ marginTop: 12}}>
						<button type="submit" className="btn btnPrimary">Register</button>
					</div>
				</form>
			)}

			<div className="card">
				{loading ? (
					<p className="muted">Loading users...</p>
				) : (
						<div className="tableWrap">
							<table className="table">
								<thead>
									<tr>
										<th>ID</th>
										<th>Email</th>
										<th>Role</th>
										<th>Edit</th>
									</tr>
								</thead>
								<tbody>
									{users.map((u) => (
										<tr key={u.user_id}>
											<td>{u.user_id}</td>
											<td>{u.user_email}</td>
											<td>
												<select
													value={u.user_role}
													onChange={(e) => handleRoleChange(u.user_id, e.target.value)}
												>
													{ROLES.map((r) => (
														<option key={r} value={r}>{r}</option>
													))}
												</select>
											</td>
											<td><Link to={`/user/${u.user_id}`}><button className="btn btnSm">Edit User</button></Link></td>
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
