import { useState } from "react";
import { Link, useNavigate } from "react-router";
import { apiFetch } from "../api/client.js";

/**
 * Registration page (`/register`) calling `POST /api/user/register` and
 * redirecting to `/login` on success.
 */
export default function RegisterPage() {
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
    <div className="authWrap">
      <div className="card">
        <div className="pageHead" style={{ marginBottom: 14 }}>
          <div>
            <h1>Create Account</h1>
            <p className="muted">Register for access to NMC MMS.</p>
          </div>
        </div>

        {error && <div className="errorBanner">{error}</div>}

        <form onSubmit={handleRegister} className="formGrid" style={{ gridTemplateColumns: "1fr" }}>
          <div className="field">
            <label htmlFor="register-email">Email</label>
            <input
              id="register-email"
              type="email"
              value={userEmail}
              placeholder="john.doe@nmc.go.ke"
              onChange={(e) => setUserEmail(e.target.value)}
              required
            />
          </div>

          <div className="field">
            <label htmlFor="register-password">Password</label>
            <input
              id="register-password"
              type="password"
              value={password}
              placeholder="Password (min 8 characters)"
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
            {submitting ? "Creating account..." : "Sign Up"}
          </button>
        </form>

        <p className="authFooter">
          Already have an account? <Link to="/login">Login</Link>
        </p>
      </div>
    </div>
  );
}
