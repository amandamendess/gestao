<template>
  <section class="customers-edit-page">
    <header class="page-header">
      <h2>Editar cliente</h2>
      <p>Ajuste os dados do cliente selecionado.</p>
    </header>

    <div
      v-if="validationAlert"
      class="validation-alert"
      role="alert"
      aria-live="polite"
    >
      <p>{{ validationAlert }}</p>
    </div>

    <p v-if="loadingInitial" class="loading">Carregando cliente...</p>

    <CustomerForm
      v-else
      v-model="form"
      :errors="errors"
      :loading="loading"
      submit-label="Salvar alterações"
      @submit="submit"
      @cancel="goBack"
    />
  </section>
</template>

<script setup>
import { computed, ref, onMounted, reactive } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import CustomerForm from "../../components/customers/CustomerForm.vue";
import CustomerService from "../../service/CustomerService";

const route = useRoute();
const router = useRouter();

const loadingInitial = ref(true);
const loading = ref(false);

const form = ref({
  type: "individual",
  name: "",
  trade_name: "",
  document: "",
  state_registration: "",
  email: "",
  phone: "",
  mobile: "",
  zip_code: "",
  street: "",
  number: "",
  complement: "",
  neighborhood: "",
  city: "",
  state: "",
  notes: "",
  status: true,
});

const errors = reactive({});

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

const loadCustomer = async () => {
  loadingInitial.value = true;

  try {
    const response = await CustomerService.get(route.params.id);
    const customer = response.data.result;

    form.value = {
      type: customer.type || "individual",
      name: customer.name || "",
      trade_name: customer.trade_name || "",
      document: customer.formatted_document || customer.document || "",
      state_registration: customer.state_registration || "",
      email: customer.email || "",
      phone: customer.phone || "",
      mobile: customer.mobile || "",
      zip_code: customer.address?.zip_code || "",
      street: customer.address?.street || "",
      number: customer.address?.number || "",
      complement: customer.address?.complement || "",
      neighborhood: customer.address?.neighborhood || "",
      city: customer.address?.city || "",
      state: customer.address?.state || "",
      notes: customer.notes || "",
      status: !!customer.status,
    };
  } catch (requestError) {
    await Swal.fire("Erro", "Cliente não encontrado.", "error");
    router.replace({ name: "customers.index" });
  } finally {
    loadingInitial.value = false;
  }
};

const submit = async () => {
  if (loading.value) {
    return;
  }

  clearErrors();
  loading.value = true;

  try {
    await CustomerService.update(route.params.id, form.value);
    await Swal.fire("Sucesso", "Cliente atualizado com sucesso.", "success");
    router.replace({ name: "customers.show", params: { id: route.params.id } });
  } catch (requestError) {
    const payload = requestError.response?.data;

    if (requestError.response?.status === 422 && payload?.errors) {
      Object.entries(payload.errors).forEach(([field, messages]) => {
        errors[field] = messages[0];
      });
    } else {
      await Swal.fire("Erro", "Nao foi possivel atualizar o cliente.", "error");
    }
  } finally {
    loading.value = false;
  }
};

const goBack = () => {
  router.push({ name: "customers.show", params: { id: route.params.id } });
};

onMounted(loadCustomer);
</script>

<style scoped>
.customers-edit-page {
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

.loading {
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
