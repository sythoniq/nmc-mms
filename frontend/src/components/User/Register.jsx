import { useState } from "react";
import { Link, useNavigate } from "react-router";
import { apiFetch } from "../../api/client.js";
import styles from "./register.module.css";

/**
 * Registration form calling `POST /api/user/register` and redirecting to
 * `/login` on success.
 */
export default function Register() {
  const [userEmail, setUserEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const navigate = useNavigate();

  async function handleRegister(e) {
    e.preventDefault();
    setError("");
    setSubmitting(true);

    try {
      await apiFetch("/user/register", {
        method: "POST",
        body: { user_email: userEmail, user_password: password },
      });
      navigate("/login");
    } catch (err) {
      setError(err.message || "Registration failed");
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className={styles.registerPage}>
      <div className={styles.registerWrapper}>
        <h2>Sign Up</h2>
        {error && <div className="errorBanner">{error}</div>}
        <form onSubmit={handleRegister} className={styles.registerForm}>
          <div>
            <label>Email</label>
            <input
              type="email"
              value={userEmail}
              placeholder="john.doe@nmc.go.ke"
              onChange={(e) => setUserEmail(e.target.value)}
              required
            />
          </div>
          <div>
            <label>Password</label>
            <input
              type="password"
              value={password}
              placeholder="Password (min 8 characters)"
              minLength="8"
              onChange={(e) => setPassword(e.target.value)}
              required
            />
          </div>

          <button disabled={submitting}>
            {submitting ? "Creating account..." : "Sign Up"}
          </button>
        </form>
        <span className="splitLine" />
        <span>
          Already have an account? <Link to="/login">Login</Link>
        </span>
      </div>
    </div>
  );
}
