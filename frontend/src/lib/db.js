import { openDB } from "idb";

const DB_NAME = "loan-campaign-db";
const DB_VERSION = 1;
const STORE_SUBMISSIONS = "submissions";

function getDb() {
  return openDB(DB_NAME, DB_VERSION, {
    upgrade(db) {
      if (!db.objectStoreNames.contains(STORE_SUBMISSIONS)) {
        const store = db.createObjectStore(STORE_SUBMISSIONS, {
          keyPath: "local_id",
          autoIncrement: true,
        });
        store.createIndex("status", "status");
        store.createIndex("email", "payload.email");
        store.createIndex("created_at", "created_at");
      }
    },
  });
}

export async function addSubmission(payload, status = "pending") {
  const db = await getDb();
  return db.add(STORE_SUBMISSIONS, {
    payload,
    status,
    error: null,
    server_id: null,
    created_at: new Date().toISOString(),
    updated_at: new Date().toISOString(),
  });
}

export async function updateSubmission(localId, patch) {
  const db = await getDb();
  const current = await db.get(STORE_SUBMISSIONS, localId);
  if (!current) return;

  await db.put(STORE_SUBMISSIONS, {
    ...current,
    ...patch,
    updated_at: new Date().toISOString(),
  });
}

export async function getPendingSubmissions() {
  const db = await getDb();
  return db.getAllFromIndex(STORE_SUBMISSIONS, "status", "pending");
}

export async function listRecentSubmissions(limit = 20) {
  const db = await getDb();
  const all = await db.getAll(STORE_SUBMISSIONS);
  return all
    .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
    .slice(0, limit);
}
