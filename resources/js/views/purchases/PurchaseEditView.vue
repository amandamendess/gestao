<template>
  <section class="purchase-edit-page">
    <header class="page-header">
      <h2>Compras / Editar compra</h2>
      <p v-if="purchaseNumber">Compra {{ purchaseNumber }}</p>
    </header>

    <div v-if="loading">Carregando compra...</div>

    <PurchaseForm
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
import PurchaseForm from "../../components/purchases/PurchaseForm.vue";
import PurchaseService from "../../service/PurchaseService";

const route = useRoute();
const router = useRouter();

const loading = ref(false);
const purchaseNumber = ref("");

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

const loadPurchase = async () => {
  loading.value = true;

  try {
    const response = await PurchaseService.get(route.params.id);
    const purchase = response.data.result;

    if (purchase.status !== "draft") {
      await Swal.fire(
        "Aviso",
        "Apenas compras em rascunho podem ser editadas.",
        "warning"
      );
      router.push({ name: "purchases.show", params: { id: route.params.id } });
      return;
    }

    purchaseNumber.value = purchase.number;
    form.value.purchase_date =
      purchase.purchase_date || form.value.purchase_date;
    form.value.expected_delivery_date = purchase.expected_delivery_date || "";
    form.value.supplier_id = purchase.supplier?.id || null;
    form.value.notes = purchase.notes || "";
    form.value.discount = purchase.discount || "0.00";
    form.value.surcharge = purchase.surcharge || "0.00";
    form.value.freight = purchase.freight || "0.00";
    form.value.items = (purchase.items || []).map((item) => ({
      product_id: item.product_id,
      product_name: item.product_name,
      product_sku: item.product_sku,
      measurement_unit: item.measurement_unit,
      allows_decimal: item.product?.measurement_unit?.allows_decimal || false,
      quantity: item.quantity,
      unit_cost: item.unit_cost,
      discount: item.discount,
    }));
    form.value.payments = (purchase.payments || []).map((payment) => ({
      payment_method: payment.payment_method,
      amount: payment.amount,
      due_date: payment.due_date || "",
      paid_at: payment.paid_at ? String(payment.paid_at).slice(0, 10) : "",
      installment_number: payment.installment_number,
      notes: payment.notes || "",
    }));
  } catch {
    await Swal.fire("Erro", "Não foi possível carregar a compra.", "error");
    router.push({ name: "purchases.index" });
  } finally {
    loading.value = false;
  }
};

const updateDraft = async () => {
  clearErrors();

  try {
    await PurchaseService.update(route.params.id, { ...form.value });
    await Swal.fire(
      "Sucesso",
      "Compra em rascunho atualizada com sucesso.",
      "success"
    );
    await router.push({
      name: "purchases.show",
      params: { id: route.params.id },
    });
  } catch (error) {
    if (error.response?.status === 422) {
      fillValidationErrors(error.response.data.errors || {});
    }

    await Swal.fire(
      "Erro",
      error.response?.data?.message || "Não foi possível atualizar a compra.",
      "error"
    );
  }
};

const goBack = () => {
  router.push({ name: "purchases.show", params: { id: route.params.id } });
};

onMounted(loadPurchase);
</script>
