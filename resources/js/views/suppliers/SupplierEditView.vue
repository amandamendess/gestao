<template>
  <section class="suppliers-edit-page">
    <header class="page-header">
      <h2>Editar fornecedor</h2>
      <p>Ajuste os dados do fornecedor selecionado.</p>
    </header>

    <div
      v-if="validationAlert"
      class="validation-alert"
      role="alert"
      aria-live="polite"
    >
      <p>{{ validationAlert }}</p>
    </div>

    <p v-if="loadingInitial" class="loading">Carregando fornecedor...</p>

    <SupplierForm
      v-else
      v-model="form"
      :errors="errors"
      :loading="loading"
      submit-label="Salvar alterações"
      :show-status="true"
      @submit="submit"
      @cancel="goBack"
    />
  </section>
</template>

<script setup>
import { computed, ref, onMounted, reactive } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import SupplierForm from "../../components/suppliers/SupplierForm.vue";
import SupplierService from "../../service/SupplierService";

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

const loadSupplier = async () => {
  loadingInitial.value = true;

  try {
    const response = await SupplierService.get(route.params.id);
    const supplier = response.data.result;

    form.value = {
      type: supplier.type || "individual",
      name: supplier.name || "",
      trade_name: supplier.trade_name || "",
      document: supplier.formatted_document || supplier.document || "",
      state_registration: supplier.state_registration || "",
      email: supplier.email || "",
      phone: supplier.phone || "",
      mobile: supplier.mobile || "",
      contact_name: supplier.contact?.name || "",
      contact_email: supplier.contact?.email || "",
      contact_phone: supplier.contact?.phone || "",
      zip_code: supplier.address?.zip_code || "",
      street: supplier.address?.street || "",
      number: supplier.address?.number || "",
      complement: supplier.address?.complement || "",
      neighborhood: supplier.address?.neighborhood || "",
      city: supplier.address?.city || "",
      state: supplier.address?.state || "",
      payment_terms: supplier.payment_terms || "",
      notes: supplier.notes || "",
      status: !!supplier.status,
    };
  } catch (requestError) {
    await Swal.fire("Erro", "Fornecedor não encontrado.", "error");
    router.replace({ name: "suppliers.index" });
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
    await SupplierService.update(route.params.id, form.value);
    await Swal.fire("Sucesso", "Fornecedor atualizado com sucesso.", "success");
    router.replace({ name: "suppliers.show", params: { id: route.params.id } });
  } catch (requestError) {
    const payload = requestError.response?.data;

    if (requestError.response?.status === 422 && payload?.errors) {
      Object.entries(payload.errors).forEach(([field, messages]) => {
        errors[field] = messages[0];
      });
    } else {
      await Swal.fire(
        "Erro",
        "Não foi possível atualizar o fornecedor.",
        "error"
      );
    }
  } finally {
    loading.value = false;
  }
};

const goBack = () => {
  router.push({ name: "suppliers.show", params: { id: route.params.id } });
};

onMounted(loadSupplier);
</script>

<style scoped>
.suppliers-edit-page {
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
