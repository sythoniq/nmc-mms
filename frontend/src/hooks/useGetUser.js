import { useEffect, useState } from "react";
import { apiFetch } from "../api/client";

export function useCurrentUser() {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    const controller = new AbortController();
    let alive = true;

    (async () => {
      try {
        const data = await apiFetch("/user/me", { signal: controller.signal });
        if (alive) setUser(data.user);
      } catch (err) {
        if (err.name === "AbortError") return;
        if (alive) setError(err);
      } finally {
        if (alive) setLoading(false);
      }
    })();

    return () => {
      alive = false;
      controller.abort();
    };
  }, []);

  return { user, loading, error };
}
