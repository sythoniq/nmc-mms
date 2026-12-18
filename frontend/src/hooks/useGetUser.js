import { useCallback, useEffect, useState } from "react";
import { apiFetch, getToken } from "../api/client";

/**
 * Loads the currently authenticated user from `/user/me` whenever a JWT token
 * is stored in `localStorage`.
 *
 * Exposes `refreshUser()` so Login and Logout can re-sync app state without a
 * full page reload.
 */
export function useCurrentUser() {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(() => Boolean(getToken()));
  const [error, setError] = useState(null);

  const refreshUser = useCallback(async () => {
    if (!getToken()) {
      setUser(null);
      setLoading(false);
      return;
    }

    setLoading(true);
    setError(null);
    try {
      const data = await apiFetch("/user/me");
      setUser(data.user ?? null);
    } catch (err) {
      setUser(null);
      setError(err);
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    if (!getToken()) return;

    const controller = new AbortController();
    let alive = true;

    apiFetch("/user/me", { signal: controller.signal })
      .then((data) => {
        if (alive) setUser(data.user ?? null);
      })
      .catch((err) => {
        if (err.name === "AbortError") return;
        if (alive) {
          setUser(null);
          setError(err);
        }
      })
      .finally(() => {
        if (alive) setLoading(false);
      });

    return () => {
      alive = false;
      controller.abort();
    };
  }, []);

  return { user, loading, error, setUser, refreshUser };
}
