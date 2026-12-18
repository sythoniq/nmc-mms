/**
 * Shared HTTP client for talking to the Laravel MMS API.
 *
 * Reads the base URL from `VITE_BASE_API` (matching `.env`), attaches the
 * hand-rolled JWT Bearer token from `localStorage`, and normalizes Laravel
 * validation/error responses into `ApiError`.
 */

const TOKEN_KEY = "jwt-token";
const API_BASE = (
  import.meta.env.VITE_BASE_API ||
  import.meta.env.VITE_API_URL ||
  "http://localhost:8000/api"
).replace(/\/$/, "");

export const getToken = () => localStorage.getItem(TOKEN_KEY);
export const setToken = (token) => localStorage.setItem(TOKEN_KEY, token);
export const clearToken = () => localStorage.removeItem(TOKEN_KEY);

export class ApiError extends Error {
  constructor(status, message, data = null) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.data = data;
  }
}

/**
 * Turn Laravel error payloads (`{ message, errors }` or plain strings) into a
 * single human-readable message for banners.
 */
function extractErrorMessage(payload, status) {
  if (typeof payload === "string" && payload.trim()) return payload;
  if (payload?.errors && typeof payload.errors === "object") {
    const first = Object.values(payload.errors).flat()[0];
    if (first) return first;
  }
  return payload?.message ?? `Request failed (${status})`;
}

/**
 * Perform an authenticated JSON fetch against the backend API.
 */
export async function apiFetch(path, { body, headers, ...options } = {}) {
  const merged = { Accept: "application/json", ...headers };
  const token = getToken();

  if (token) merged.Authorization = `Bearer ${token}`;
  if (body && !merged["Content-Type"]) merged["Content-Type"] = "application/json";

  const res = await fetch(`${API_BASE}${path}`, {
    ...options,
    headers: merged,
    body: body && typeof body !== "string" ? JSON.stringify(body) : body,
  });

  if (res.status === 401) {
    clearToken();
  }

  if (!res.ok) {
    const payload = await res.json().catch(() => ({}));
    throw new ApiError(res.status, extractErrorMessage(payload, res.status), payload);
  }

  return res.status === 204 ? null : res.json();
}
