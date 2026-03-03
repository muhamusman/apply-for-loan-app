<script setup>
import { onMounted, reactive, ref, watch } from "vue";
import { getApplications } from "../lib/api";
import { listRecentSubmissions } from "../lib/db";

const props = defineProps({
  token: {
    type: String,
    required: true,
  },
});

const emit = defineEmits(["unauthorized"]);

const loading = ref(false);
const items = ref([]);
const page = ref(1);
const lastPage = ref(1);
const total = ref(0);
const localRecent = ref([]);
const error = ref("");

const filters = reactive({
  search: "",
  high_risk: "",
  employment_type: "",
  per_page: 10,
});

async function load() {
  loading.value = true;
  error.value = "";
  try {
    const result = await getApplications({
      token: props.token,
      page: page.value,
      per_page: filters.per_page,
      search: filters.search || undefined,
      high_risk: filters.high_risk === "" ? undefined : filters.high_risk,
      employment_type: filters.employment_type || undefined,
    });

    items.value = result.data || [];
    page.value = result.current_page || 1;
    lastPage.value = result.last_page || 1;
    total.value = result.total || 0;
  } catch (e) {
    if (e.status === 401) {
      emit("unauthorized");
      return;
    }
    error.value = e.message || "Failed to load applications.";
  } finally {
    loading.value = false;
  }
}

async function loadLocalRecent() {
  localRecent.value = await listRecentSubmissions(5);
}

function previousPage() {
  if (page.value > 1) {
    page.value -= 1;
    load();
  }
}

function nextPage() {
  if (page.value < lastPage.value) {
    page.value += 1;
    load();
  }
}

function applyFilters() {
  page.value = 1;
  load();
}

watch(
  () => filters.per_page,
  () => {
    applyFilters();
  }
);

onMounted(async () => {
  await Promise.all([load(), loadLocalRecent()]);
});
</script>

<template>
  <section class="card">
    <h2>Admin Dashboard</h2>

    <div class="filters">
      <input
        v-model.trim="filters.search"
        type="text"
        placeholder="Search by name or email"
      />

      <select v-model="filters.high_risk">
        <option value="">All Risks</option>
        <option value="1">High Risk</option>
        <option value="0">Low Risk</option>
      </select>

      <select v-model="filters.employment_type">
        <option value="">All Employment Types</option>
        <option value="salaried">Salaried</option>
        <option value="self-employed">Self-employed</option>
      </select>

      <select v-model.number="filters.per_page">
        <option :value="10">10 / page</option>
        <option :value="20">20 / page</option>
        <option :value="50">50 / page</option>
      </select>

      <button type="button" @click="applyFilters">Apply</button>
    </div>

    <p v-if="error" class="err">{{ error }}</p>
    <p v-if="loading" class="muted">Loading applications...</p>

    <div v-else class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Employment</th>
            <th>Income</th>
            <th>Loan</th>
            <th>Risk</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in items" :key="row.id">
            <td>{{ row.first_name }} {{ row.last_name }}</td>
            <td>{{ row.email }}</td>
            <td>{{ row.phone }}</td>
            <td>{{ row.employment_type }}</td>
            <td>{{ row.monthly_income }}</td>
            <td>{{ row.loan_amount }}</td>
            <td>
              <span :class="row.risk_flag ? 'tag danger' : 'tag ok'">
                {{ row.risk_flag ? "High Risk" : "Normal" }}
              </span>
              <div v-if="row.notes" class="muted small">{{ row.notes }}</div>
            </td>
          </tr>
          <tr v-if="items.length === 0">
            <td colspan="7" class="muted">No records found.</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="pager">
      <button type="button" @click="previousPage" :disabled="page <= 1">Prev</button>
      <span>Page {{ page }} of {{ lastPage }} ({{ total }} total)</span>
      <button type="button" @click="nextPage" :disabled="page >= lastPage">Next</button>
    </div>

    <div class="local">
      <h3>Recent Local Submissions (IndexedDB)</h3>
      <ul>
        <li v-for="item in localRecent" :key="item.local_id">
          {{ item.payload.first_name }} {{ item.payload.last_name }} ({{ item.payload.email }}) -
          {{ item.status }}
        </li>
      </ul>
    </div>
  </section>
</template>
