import { useState } from "react";
import { Link, useNavigate, useOutletContext } from "react-router";
import { apiFetch, setToken } from "../../api/client.js";
import styles from "./login.module.css";

/**
 * Login form that exchanges email/password for a hand-rolled JWT via
 * `POST /api/user/login`, stores it in `localStorage`, and refreshes the
 * session user context.
 */
export default function Login() {
  const { refreshUser } = useOutletContext() ?? {};
  const [userEmail, setUserEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const navigate = useNavigate();

  async function handleLogin(e) {
    e.preventDefault();
    setError("");
    setSubmitting(true);

    try {
      const data = await apiFetch("/user/login", {
        method: "POST",
        body: { user_email: userEmail, user_password: password },
      });

      setToken(data.token);
      if (refreshUser) await refreshUser();
      navigate("/dashboard");
    } catch (err) {
      setError(err.message || "Failed to log in");
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className={styles.loginPage}>
      <div className={styles.loginWrapper}>
        <h2>Login</h2>
        {error && <div className="errorBanner">{error}</div>}
        <form onSubmit={handleLogin} className={styles.loginForm}>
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
              placeholder="Password"
              minLength="8"
              onChange={(e) => setPassword(e.target.value)}
              required
            />
          </div>

          <button disabled={submitting}>
            {submitting ? "Signing in..." : "Login"}
          </button>
        </form>
        <span className="splitLine" />
        <span>
          Don&apos;t have an account? <Link to="/register">Create an account</Link>
        </span>
      </div>
    </div>
  );
}
