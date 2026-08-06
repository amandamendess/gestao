<template>
  <section class="sale-create-page">
    <header class="page-header">
      <h2>Vendas / Nova venda</h2>
      <p>Preencha os dados para salvar a venda como rascunho.</p>
    </header>

    <SaleForm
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
import SaleForm from "../../components/sales/SaleForm.vue";
import SaleService from "../../service/SaleService";

const router = useRouter();

const form = ref({
  sale_date: new Date().toISOString().slice(0, 10),
  customer_id: null,
  notes: "",
  discount: "0.00",
  surcharge: "0.00",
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
    const response = await SaleService.create({ ...form.value });
    await Swal.fire("Sucesso", "Venda salva como rascunho.", "success");
    await router.push({
      name: "sales.show",
      params: { id: response.data.result.id },
    });
  } catch (error) {
    if (error.response?.status === 422) {
      fillValidationErrors(error.response.data.errors || {});
    }

    await Swal.fire(
      "Erro",
      error.response?.data?.message || "Não foi possível salvar a venda.",
      "error"
    );
  }
};

const goBack = () => {
  router.push({ name: "sales.index" });
};
</script>
