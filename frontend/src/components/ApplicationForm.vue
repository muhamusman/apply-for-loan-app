<script setup>
import { onMounted, reactive, ref } from "vue";
import { submitApplication, syncPendingApplications } from "../lib/api";

const form = reactive({
  first_name: "",
  last_name: "",
  email: "",
  phone: "",
  loan_amount: "",
  employment_type: "salaried",
  monthly_income: "",
  consent: false,
});

const submitting = ref(false);
const message = ref("");
const error = ref("");
const showManualSyncButton = false;

function resetForm() {
  form.first_name = "";
  form.last_name = "";
  form.email = "";
  form.phone = "";
  form.loan_amount = "";
  form.employment_type = "salaried";
  form.monthly_income = "";
  form.consent = false;
}

async function onSubmit() {
  submitting.value = true;
  message.value = "";
  error.value = "";

  const payload = {
    ...form,
    loan_amount: Number(form.loan_amount),
    monthly_income: Number(form.monthly_income),
    consent: form.consent,
  };

  try {
    const result = await submitApplication(payload);

    if (result.mode === "online") {
      message.value =
        "Application submitted successfully. Your details were saved.";
    } else {
      message.value =
        "You are offline or server is unavailable. Application is queued locally and will sync automatically.";
    }
    resetForm();
  } catch (e) {
    error.value = e.message || "Unable to submit application.";
  } finally {
    submitting.value = false;
  }
}

async function syncNow() {
  const synced = await syncPendingApplications();
  if (synced > 0) {
    message.value = `${synced} queued application(s) synced successfully.`;
    error.value = "";
  }
}

onMounted(() => {
  window.addEventListener("online", syncNow);
  syncNow();
});
</script>

<template>
  <section class="card">
    <h2>Personal Loan Application</h2>
    <p class="muted">Please complete all required fields.</p>

    <form class="grid" @submit.prevent="onSubmit">
      <label>
        First Name
        <input v-model.trim="form.first_name" type="text" required />
      </label>

      <label>
        Last Name
        <input v-model.trim="form.last_name" type="text" required />
      </label>

      <label>
        Email
        <input v-model.trim="form.email" type="email" required />
      </label>

      <label>
        Phone Number
        <input v-model.trim="form.phone" type="text" required />
      </label>

      <label>
        Loan Amount
        <input v-model.number="form.loan_amount" type="number" min="0" required />
      </label>

      <label>
        Employment Type
        <select v-model="form.employment_type" required>
          <option value="salaried">Salaried</option>
          <option value="self-employed">Self-employed</option>
        </select>
      </label>

      <label>
        Monthly Income
        <input
          v-model.number="form.monthly_income"
          type="number"
          min="0"
          required
        />
      </label>

      <label class="consent">
        <input v-model="form.consent" type="checkbox" required />
        I consent to be contacted about my loan application.
      </label>

      <div class="actions">
        <button :disabled="submitting" type="submit">
          {{ submitting ? "Submitting..." : "Submit Application" }}
        </button>
        <button
          v-if="showManualSyncButton"
          type="button"
          class="secondary"
          @click="syncNow"
        >
          Sync Pending
        </button>
      </div>
    </form>

    <p v-if="message" class="ok">{{ message }}</p>
    <p v-if="error" class="err">{{ error }}</p>
  </section>
</template>
