import { useEffect, useState } from 'react'
import { Link, useOutletContext, useParams } from 'react-router'
import { apiFetch } from "../api/client.js"

const ROLES = ["admin", "manager", "technician", "personnel", "management"];
const EMPTY_FORM = { user_email: "", user_password: "", user_role: "personnel" }

// Display user details as well as an option to edit the users details...
export default function UserEdit() {	
	const { userId } = useParams();
	const currentUser = useOutletContext().user;

	const [user, setUser] = useState(null) 
	const [editing, setEditing] = useState(false)
	const [form, setForm] = useState(EMPTY_FORM)
	const [loading, setLoading] = useState(true)
	const [error, setError] = useState("")
	const [notice, setNotice] = useState("")

	const canManage = ["admin", "manage"].includes(user?.user_role)


	useEffect(() => {
		let alive = true;
		apiFetch(`/user/${userId}`)
			.then((data) => {
				if (!alive) return;
				setUser(data.user)
				setForm({ ...form, user_email: data.user.user_email, user_role: data.user.user_role})
				setError("")
			})
			.catch((err) => {
				if (alive) setError(err.message || "Failed to get user.")
			})
			.finally(() => {
				if (alive) setLoading(false)
			})

		return () => {
			alive = false;
		}
	}, [userId])

	async function handleEditUser() {

	}

	return (
		<div>
			{error && <div className="errorBanner">{error}</div>}
			{notice && <div className="successBanner">{notice}</div>}

			<form className="card" onSubmit={handleEditUser}>
				<h2>Edit User</h2>
				<div className="formGrid">
					<div className="field">
						<label>User Email *</label>
						<input
							type="email"
							value={form.user_email}
							onChange={(e) => setForm({ ...form, user_email: e.target.value})}
						/>
					</div>
					<div className="field">
						<label>User Password *</label>
						<input
							type="password"
							value={form.user_password}
							onChange={(e) => setForm({ ...form, user_password: e.target.value })}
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
					<button type="submit" className="btn btnPrimary">Update</button>
				</div>
			</form>
			<div className="actions" style={{ marginTop: 12}}>
				<button className="btn btnDanger">Delete User</button>
			</div>
		</div>
	)
}
