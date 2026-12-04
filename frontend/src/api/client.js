const TOKEN_KEY = "jwt-token";

export const getToken = () => localStorage.getItem(TOKEN_KEY);
export const setToken = (token) => localStorage.setItem(TOKEN_KEY, token);
export const clearToken = () => localStorage.removeItem(TOKEN_KEY);

export class ApiError extends Error {
  constructor(status, message) {
    super(message);
    this.name = "ApiError";
    this.status = status;
  }
}

export async function apiFetch(path, { body, headers, ...options } = {}) {
  const merged = { Accept: "application/json", ...headers };
  const token = getToken();

  if (token) merged.Authorization = `Bearer ${token}`;
  if (body && !merged["Content-Type"]) merged["Content-Type"] = "application/json";

  const res = await fetch(`${import.meta.env.VITE_API_URL}${path}`, {
    ...options,
    headers: merged,
    body: body && typeof body !== "string" ? JSON.stringify(body) : body,
  });

  if (res.status === 401) clearToken();

  if (!res.ok) {
    const payload = await res.json().catch(() => ({}));
    throw new ApiError(res.status, payload.message ?? `Request failed (${res.status})`);
  }

  return res.status === 204 ? null : res.json();
}
