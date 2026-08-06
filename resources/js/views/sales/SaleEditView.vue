<template>
  <section class="sale-edit-page">
    <header class="page-header">
      <h2>Vendas / Editar venda</h2>
      <p v-if="saleNumber">Venda {{ saleNumber }}</p>
    </header>

    <div v-if="loading">Carregando venda...</div>

    <SaleForm
      v-else
      v-model="form"
      :errors="errors"
      submit-label="Atualizar rascunho"
      @submit="updateDraft"
      @cancel="goBack"
    />
  </section>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import SaleForm from "../../components/sales/SaleForm.vue";
import SaleService from "../../service/SaleService";

const route = useRoute();
const router = useRouter();

const loading = ref(false);
const saleNumber = ref("");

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

const loadSale = async () => {
  loading.value = true;

  try {
    const response = await SaleService.get(route.params.id);
    const sale = response.data.result;

    if (sale.status !== "draft") {
      await Swal.fire(
        "Aviso",
        "Apenas vendas em rascunho podem ser editadas.",
        "warning"
      );
      router.push({ name: "sales.show", params: { id: route.params.id } });
      return;
    }

    saleNumber.value = sale.number;
    form.value.sale_date = sale.sale_date || form.value.sale_date;
    form.value.customer_id = sale.customer?.id || null;
    form.value.notes = sale.notes || "";
    form.value.discount = sale.discount || "0.00";
    form.value.surcharge = sale.surcharge || "0.00";
    form.value.items = (sale.items || []).map((item) => ({
      product_id: item.product_id,
      product_name: item.product_name,
      product_sku: item.product_sku,
      measurement_unit: item.measurement_unit,
      allows_decimal: item.product?.measurement_unit?.allows_decimal || false,
      stock: item.product?.stock || "0.000",
      stock_label: item.measurement_unit || "Não informado",
      quantity: item.quantity,
      unit_price: item.unit_price,
      discount: item.discount,
    }));
    form.value.payments = (sale.payments || []).map((payment) => ({
      payment_method: payment.payment_method,
      amount: payment.amount,
      due_date: payment.due_date || "",
      paid_at: payment.paid_at ? String(payment.paid_at).slice(0, 10) : "",
      installment_number: payment.installment_number,
      notes: payment.notes || "",
    }));
  } catch {
    await Swal.fire("Erro", "Não foi possível carregar a venda.", "error");
    router.push({ name: "sales.index" });
  } finally {
    loading.value = false;
  }
};

const updateDraft = async () => {
  clearErrors();

  try {
    await SaleService.update(route.params.id, { ...form.value });
    await Swal.fire(
      "Sucesso",
      "Venda em rascunho atualizada com sucesso.",
      "success"
    );
    await router.push({ name: "sales.show", params: { id: route.params.id } });
  } catch (error) {
    if (error.response?.status === 422) {
      fillValidationErrors(error.response.data.errors || {});
    }

    await Swal.fire(
      "Erro",
      error.response?.data?.message || "Não foi possível atualizar a venda.",
      "error"
    );
  }
};

const goBack = () => {
  router.push({ name: "sales.show", params: { id: route.params.id } });
};

onMounted(loadSale);
</script>
