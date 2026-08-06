<template>
  <section class="purchase-create-page">
    <header class="page-header">
      <h2>Compras / Nova compra</h2>
      <p>Preencha os dados para salvar a compra como rascunho.</p>
    </header>

    <PurchaseForm
      v-model="form"
      :errors="errors"
      submit-label="Salvar como rascunho"
      @submit="saveDraft"
      @cancel="goBack"
    />
  </section>
</template>

<script setup>
import { reactive, ref } from "vue";
import { useRouter } from "vue-router";
import Swal from "sweetalert2";
import PurchaseForm from "../../components/purchases/PurchaseForm.vue";
import PurchaseService from "../../service/PurchaseService";

const router = useRouter();

const form = ref({
  purchase_date: new Date().toISOString().slice(0, 10),
  expected_delivery_date: "",
  supplier_id: null,
  notes: "",
  discount: "0.00",
  surcharge: "0.00",
  freight: "0.00",
  items: [],
  payments: [],
});

const errors = reactive({});

const clearErrors = () => {
  Object.keys(errors).forEach((key) => delete errors[key]);
};

const fillValidationErrors = (responseErrors = {}) => {
  clearErrors();
  Object.entries(responseErrors).forEach(([key, messages]) => {
    errors[key] = Array.isArray(messages) ? messages[0] : String(messages);
  });
};

const saveDraft = async () => {
  clearErrors();

  try {
    const response = await PurchaseService.create({ ...form.value });
    await Swal.fire("Sucesso", "Compra salva como rascunho.", "success");
    await router.push({
      name: "purchases.show",
      params: { id: response.data.result.id },
    });
  } catch (error) {
    if (error.response?.status === 422) {
      fillValidationErrors(error.response.data.errors || {});
    }

    await Swal.fire(
      "Erro",
      error.response?.data?.message || "Não foi possível salvar a compra.",
      "error"
    );
  }
};

const goBack = () => {
  router.push({ name: "purchases.index" });
};
</script>
