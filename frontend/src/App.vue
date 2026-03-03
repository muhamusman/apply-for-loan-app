<script setup>
import { onMounted, ref } from "vue";
import ApplicationForm from "./components/ApplicationForm.vue";
import AdminDashboard from "./components/AdminDashboard.vue";
import AdminLogin from "./components/AdminLogin.vue";
import { adminLogout, adminMe } from "./lib/api";

const activeTab = ref("apply");
const adminToken = ref(localStorage.getItem("admin_token") || "");
const adminUser = ref(null);

async function restoreAdmin() {
  if (!adminToken.value) return;

  try {
    const result = await adminMe(adminToken.value);
    adminUser.value = result.admin;
  } catch (e) {
    adminToken.value = "";
    adminUser.value = null;
    localStorage.removeItem("admin_token");
  }
}

function onAdminLogin(payload) {
  adminToken.value = payload.token;
  adminUser.value = payload.admin;
  localStorage.setItem("admin_token", payload.token);
}

async function onAdminLogout() {
  if (adminToken.value) {
    try {
      await adminLogout(adminToken.value);
    } catch (e) {
      // Ignore logout API errors and clear local session anyway.
    }
  }
  adminToken.value = "";
  adminUser.value = null;
  localStorage.removeItem("admin_token");
}

onMounted(() => {
  restoreAdmin();
});
</script>

<template>
  <div class="app-shell">
    <header class="topbar">
      <h1>Loan Campaign Portal</h1>
      <div class="tabs">
        <button
          type="button"
          :class="{ active: activeTab === 'apply' }"
          @click="activeTab = 'apply'"
        >
          Apply For Loan
        </button>
        <button
          type="button"
          :class="{ active: activeTab === 'admin' }"
          @click="activeTab = 'admin'"
        >
          Admin Dashboard
        </button>
      </div>
      <div v-if="adminUser" class="admin-meta">
        <span class="muted">Signed in as {{ adminUser.email }}</span>
        <button type="button" class="secondary" @click="onAdminLogout">Logout</button>
      </div>
    </header>

    <main class="content">
      <ApplicationForm v-if="activeTab === 'apply'" />
      <AdminLogin v-else-if="!adminToken" @logged-in="onAdminLogin" />
      <AdminDashboard
        v-else
        :token="adminToken"
        @unauthorized="onAdminLogout"
      />
    </main>
  </div>
</template>
