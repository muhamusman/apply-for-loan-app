import {
  addSubmission,
  getPendingSubmissions,
  updateSubmission,
} from "./db";

const API_BASE = import.meta.env.VITE_API_BASE_URL || "/api";

async function request(path, options = {}) {
  const response = await fetch(`${API_BASE}${path}`, {
    headers: {
      "Content-Type": "application/json",
      ...(options.headers || {}),
    },
    ...options,
  });

  const body = await response.json().catch(() => ({}));
  if (!response.ok) {
    const message =
      body.message ||
      (body.errors ? Object.values(body.errors).flat().join(" ") : "") ||
      "Request failed.";
    const error = new Error(message);
    error.status = response.status;
    throw error;
  }

  return body;
}

export async function submitApplication(payload) {
  const localId = await addSubmission(payload, "pending");

  try {
    const body = await request("/applications", {
      method: "POST",
      body: JSON.stringify(payload),
    });

    await updateSubmission(localId, {
      status: "synced",
      server_id: body?.data?.id ?? null,
      error: null,
    });

    return { mode: "online", data: body.data };
  } catch (error) {
    await updateSubmission(localId, {
      status: "pending",
      error: error.message,
    });

    return { mode: "queued", error: error.message };
  }
}

export async function syncPendingApplications() {
  const pending = await getPendingSubmissions();
  let syncedCount = 0;

  for (const item of pending) {
    try {
      const body = await request("/applications", {
        method: "POST",
        body: JSON.stringify(item.payload),
      });

      await updateSubmission(item.local_id, {
        status: "synced",
        server_id: body?.data?.id ?? null,
        error: null,
      });

      syncedCount += 1;
    } catch (error) {
      await updateSubmission(item.local_id, {
        status: "pending",
        error: error.message,
      });
    }
  }

  return syncedCount;
}

export async function getApplications(params = {}) {
  const token = params.token;
  const rawParams = { ...params };
  delete rawParams.token;

  const query = new URLSearchParams();
  Object.entries(rawParams).forEach(([key, value]) => {
    if (value !== "" && value !== null && value !== undefined) {
      query.set(key, String(value));
    }
  });

  const suffix = query.toString() ? `?${query.toString()}` : "";
  return request(`/applications${suffix}`, {
    headers: token
      ? {
          Authorization: `Bearer ${token}`,
        }
      : {},
  });
}

export async function adminLogin(credentials) {
  return request("/admin/login", {
    method: "POST",
    body: JSON.stringify(credentials),
  });
}

export async function adminMe(token) {
  return request("/admin/me", {
    headers: {
      Authorization: `Bearer ${token}`,
    },
  });
}

export async function adminLogout(token) {
  return request("/admin/logout", {
    method: "POST",
    headers: {
      Authorization: `Bearer ${token}`,
    },
  });
}
