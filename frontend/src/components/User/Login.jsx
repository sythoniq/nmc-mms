import { useState } from 'react'
import { Link, useNavigate } from 'react-router'

import styles from './login.module.css'

export default function Login() {
	const API = import.meta.env.VITE_BASE_API;
	const [ userEmail, setUserEmail ] = useState('')
	const [ password, setPassword ] = useState('')
	const navigate = useNavigate()

	async function handleLogin(e) {
		e.preventDefault()	

		try {
			const res = await fetch(`${API}/user/login`, {
				method: "POST",
				headers: {
					'Content-Type': 'application/json'
				},
				body: JSON.stringify({'user_email': userEmail, 'user_password': password})
			});
			const data = await res.json()

			if (res.status != 200) {
				throw new Error("Server error?")
			}
			localStorage.setItem("jwt-token", data.token);
			return navigate("/");
		} catch(e) {
			return e;
		}
	}

	return (
		<div className={styles.loginPage} >
			<div className={styles.loginWrapper}>
				<h2>Login</h2>
				<form onSubmit={handleLogin} className={styles.loginForm}>
					<div>
						<label>Email</label>
						<input type="email" placeholder="john.doe@nmc.go.ke" onChange={(e) => setUserEmail(e.target.value)} required />
					</div>
					<div>
						<label>Password</label>
						<input type="password" placeholder="Password" minLength="8" onChange={(e) => setPassword(e.target.value)} required />
					</div>

					<button>Login</button>
				</form>
				<span className="splitLine"></span>
				<span>Don't have an account? <Link to="/register">Create an account</Link></span>
			</div>
		</div>
	)
}

