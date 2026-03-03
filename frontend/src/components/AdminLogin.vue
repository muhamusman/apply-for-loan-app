<script setup>
import { reactive, ref } from "vue";
import { adminLogin } from "../lib/api";

const emit = defineEmits(["logged-in"]);

const form = reactive({
  email: "",
  password: "",
});

const loading = ref(false);
const error = ref("");

async function onSubmit() {
  loading.value = true;
  error.value = "";

  try {
    const result = await adminLogin(form);
    emit("logged-in", result);
  } catch (e) {
    error.value = e.message || "Login failed.";
  } finally {
    loading.value = false;
  }
}
</script>

<template>
  <section class="card login-card">
    <h2>Admin Login</h2>
    <p class="muted">Sign in to access the protected dashboard.</p>

    <form class="grid" @submit.prevent="onSubmit">
      <label>
        Email
        <input v-model.trim="form.email" type="email" required />
      </label>

      <label>
        Password
        <input v-model="form.password" type="password" required minlength="8" />
      </label>

      <div class="actions">
        <button type="submit" :disabled="loading">
          {{ loading ? "Signing in..." : "Sign In" }}
        </button>
      </div>
    </form>

    <p v-if="error" class="err">{{ error }}</p>
  </section>
</template>
