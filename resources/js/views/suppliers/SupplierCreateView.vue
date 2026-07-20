<template>
  <section class="suppliers-create-page">
    <header class="page-header">
      <h2>Novo fornecedor</h2>
      <p>Preencha os dados para cadastrar um novo fornecedor.</p>
    </header>

    <div
      v-if="validationAlert"
      class="validation-alert"
      role="alert"
      aria-live="polite"
    >
      <p>{{ validationAlert }}</p>
    </div>

    <SupplierForm
      v-model="form"
      :errors="errors"
      :loading="loading"
      submit-label="Cadastrar"
      :show-status="true"
      @submit="submit"
      @cancel="goBack"
    />
  </section>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import Swal from "sweetalert2";
import SupplierForm from "../../components/suppliers/SupplierForm.vue";
import SupplierService from "../../service/SupplierService";

const router = useRouter();

const form = ref({
  type: "individual",
  name: "",
  trade_name: "",
  document: "",
  state_registration: "",
  email: "",
  phone: "",
  mobile: "",
  contact_name: "",
  contact_email: "",
  contact_phone: "",
  zip_code: "",
  street: "",
  number: "",
  complement: "",
  neighborhood: "",
  city: "",
  state: "",
  payment_terms: "",
  notes: "",
  status: true,
});

const errors = reactive({});
const loading = ref(false);

const validationAlert = computed(() => {
  const invalidFields = Object.entries(errors)
    .filter(([, value]) => !!value)
    .map(([field]) => field);

  if (!invalidFields.length) {
    return "";
  }

  return `Verifique os campos com erro: ${invalidFields.join(", ")}.`;
});

const clearErrors = () => {
  Object.keys(errors).forEach((key) => {
    errors[key] = "";
  });
};

const submit = async () => {
  if (loading.value) {
    return;
  }

  clearErrors();
  loading.value = true;

  try {
    await SupplierService.create(form.value);
    await Swal.fire("Sucesso", "Fornecedor cadastrado com sucesso.", "success");
    await router.replace({ name: "suppliers.index" });
  } catch (requestError) {
    const payload = requestError.response?.data;

    if (requestError.response?.status === 422 && payload?.errors) {
      Object.entries(payload.errors).forEach(([field, messages]) => {
        errors[field] = messages[0];
      });
    } else {
      await Swal.fire(
        "Erro",
        "Nao foi possivel cadastrar o fornecedor.",
        "error"
      );
    }
  } finally {
    loading.value = false;
  }
};

const goBack = () => {
  router.push({ name: "suppliers.index" });
};
</script>

<style scoped>
.suppliers-create-page {
  max-width: 1100px;
  margin: 0 auto;
}

.page-header {
  margin-bottom: 14px;
}

.page-header h2 {
  margin: 0;
}

.page-header p {
  margin: 6px 0 0;
  color: #6b7280;
}

.validation-alert {
  margin-bottom: 12px;
  border: 1px solid #fecaca;
  background: #fee2e2;
  color: #991b1b;
  border-radius: 8px;
  padding: 10px 12px;
}

.validation-alert p {
  margin: 0;
  font-size: 14px;
}
</style>
