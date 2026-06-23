const API_BASE = "../backend/index.php?api=";

function token() {
  return localStorage.getItem("simuloka-token") || "";
}

function setToken(v) {
  if (v) localStorage.setItem("simuloka-token", v);
  else localStorage.removeItem("simuloka-token");
}

async function api(path, options = {}) {
  const response = await fetch(`${API_BASE}${path}`, {
    ...options,
    headers: {
      "Content-Type": "application/json",
      ...(token() ? { Authorization: `Bearer ${token()}` } : {}),
      ...(options.headers || {}),
    },
  });
  const data = await response.json();
  if (!response.ok) throw new Error(data.error || "Request gagal");
  return data;
}

window.api = api;
window.setToken = setToken;
window.getToken = token;
