<template>
  <div class="login-page">
    <div class="login-card">
      <h1>Entrar no ERP</h1>
      <p class="subtitle">
        Use seu e-mail e senha para acessar o painel interno.
      </p>

      <form class="login-form" @submit.prevent="submitLogin">
        <div class="field">
          <label for="email">E-mail</label>
          <input
            id="email"
            v-model.trim="form.email"
            type="email"
            placeholder="seu@email.com"
            :disabled="loading"
            autocomplete="email"
          />
          <small v-if="errors.email" class="error">{{ errors.email }}</small>
        </div>

        <div class="field">
          <label for="password">Senha</label>
          <div class="password-wrapper">
            <input
              id="password"
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              placeholder="Sua senha"
              :disabled="loading"
              autocomplete="current-password"
            />
            <button
              type="button"
              class="toggle-password"
              :disabled="loading"
              @click="showPassword = !showPassword"
            >
              {{ showPassword ? "Ocultar" : "Mostrar" }}
            </button>
          </div>
          <small v-if="errors.password" class="error">{{
            errors.password
          }}</small>
        </div>

        <p v-if="formError" class="form-error">{{ formError }}</p>

        <button type="submit" class="submit" :disabled="loading">
          {{ loading ? "Entrando..." : "Entrar" }}
        </button>
      </form>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import { login } from "../service/AuthService";

const route = useRoute();
const router = useRouter();

const form = reactive({
  email: "",
  password: "",
});

const errors = reactive({
  email: "",
  password: "",
});

const formError = ref("");
const loading = ref(false);
const showPassword = ref(false);

const resetErrors = () => {
  errors.email = "";
  errors.password = "";
  formError.value = "";
};

const submitLogin = async () => {
  if (loading.value) {
    return;
  }

  resetErrors();
  loading.value = true;

  try {
    await login({
      email: form.email,
      password: form.password,
    });

    const redirectPath =
      typeof route.query.redirect === "string"
        ? route.query.redirect
        : "/dashboard";
    await router.replace(redirectPath);
  } catch (error) {
    const status = error.response?.status;
    const payload = error.response?.data || {};

    if (status === 422) {
      if (payload.errors?.email?.[0]) {
        errors.email = payload.errors.email[0];
      }

      if (payload.errors?.password?.[0]) {
        errors.password = payload.errors.password[0];
      }

      formError.value = payload.message || "E-mail ou senha inválidos.";
    } else if (status === 401) {
      formError.value = "E-mail ou senha inválidos.";
    } else {
      formError.value =
        "Não foi possível entrar. Tente novamente em instantes.";
    }
  } finally {
    loading.value = false;
  }
};
</script>

<style scoped>
.login-page {
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background: linear-gradient(135deg, #f1f5f9 0%, #e2e8f0 100%);
}

.login-card {
  width: 100%;
  max-width: 420px;
  background: #ffffff;
  border-radius: 14px;
  box-shadow: 0 20px 40px rgba(15, 23, 42, 0.12);
  padding: 28px;
}

h1 {
  margin: 0;
  font-size: 26px;
  color: #0f172a;
}

.subtitle {
  margin: 8px 0 24px;
  color: #475569;
}

.login-form {
  display: grid;
  gap: 14px;
}

.field {
  display: grid;
  gap: 6px;
}

label {
  font-size: 14px;
  font-weight: 600;
  color: #334155;
}

input {
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  padding: 10px 12px;
  font-size: 14px;
}

input:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.password-wrapper {
  display: grid;
  grid-template-columns: 1fr auto;
  gap: 8px;
}

.toggle-password {
  border: 1px solid #cbd5e1;
  background: #f8fafc;
  color: #334155;
  border-radius: 10px;
  padding: 0 10px;
  font-size: 13px;
}

.submit {
  margin-top: 6px;
  border: none;
  border-radius: 10px;
  background: #1d4ed8;
  color: #fff;
  padding: 11px 14px;
  font-weight: 600;
}

.submit:disabled,
.toggle-password:disabled,
input:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.error,
.form-error {
  color: #b91c1c;
  font-size: 12px;
}

.form-error {
  margin: 0;
}
</style>
