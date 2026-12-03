import { useState } from 'react'
import { Link, useNavigate } from 'react-router'
import styles from './register.module.css'

export default function Register() {
	const API = import.meta.env.VITE_BASE_API
	const [ userEmail, setUserEmail ] = useState('')
	const [ password, setPassword ] = useState('')
	const navigate = useNavigate();

	async function handleRegister(e) {
		e.preventDefault()
		try {
			const res = await fetch(`${API}/user/register`, {
				method: "POST",
				headers: {
					'Content-Type': "application/json"
				},
				body: JSON.stringify({'user_email': userEmail, 'user_password': password})
			});
			const data = await res.json()
			
			if (res.status != 200) {
				throw new Error("Server error?")
			}

			navigate("/login")
			return;
		} catch(e) {
			return e;
		}
	}

	return (
		<div className={styles.registerPage}>
			<div className={styles.registerWrapper}>
				<h2>Sign Up</h2>
				<form onSubmit={handleRegister} className={styles.registerForm}>
					<div>
						<label>Email</label>
						<input type="email" placeholder="john.doe@nmc.go.ke" onChange={(e) => setUserEmail(e.target.value)} required />
					</div>
					<div>
						<label>Password</label>
						<input type="password" placeholder="Password" minLength="8" onChange={(e) => setPassword(e.target.value)} required />
					</div>

					<button>Sign Up</button>
				</form>
				<span className="splitLine"></span>
				<span>Already have an account? <Link to="/login">Login</Link></span>
			</div>
		</div>
	)
}
