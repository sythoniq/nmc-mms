import { useState } from "react";
import { Link, useNavigate, useOutletContext } from "react-router";
import { apiFetch, setToken } from "../api/client.js";

/**
 * Login page (`/login`) that exchanges email/password for a hand-rolled JWT
 * via `POST /api/user/login`, stores it in `localStorage`, and refreshes the
 * session user context.
 */
export default function LoginPage() {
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
    <div className="authWrap">
      <div className="card">
        <div className="pageHead" style={{ marginBottom: 14 }}>
          <div>
            <h1>Login</h1>
            <p className="muted">Sign in to the NMC Machinery Maintenance System.</p>
          </div>
        </div>

        {error && <div className="errorBanner">{error}</div>}

        <form onSubmit={handleLogin} className="formGrid" style={{ gridTemplateColumns: "1fr" }}>
          <div className="field">
            <label htmlFor="login-email">Email</label>
            <input
              id="login-email"
              type="email"
              value={userEmail}
              placeholder="john.doe@nmc.go.ke"
              onChange={(e) => setUserEmail(e.target.value)}
              required
            />
          </div>

          <div className="field">
            <label htmlFor="login-password">Password</label>
            <input
              id="login-password"
              type="password"
              value={password}
              placeholder="Password"
              minLength="8"
              onChange={(e) => setPassword(e.target.value)}
              required
            />
          </div>

          <button
            type="submit"
            className="btn btnPrimary"
            style={{ justifyContent: "center" }}
            disabled={submitting}
          >
            {submitting ? "Signing in..." : "Login"}
          </button>
        </form>

        <p className="authFooter">
          Don&apos;t have an account? <Link to="/register">Create an account</Link>
        </p>
      </div>
    </div>
  );
}
