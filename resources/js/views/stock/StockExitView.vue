<template>
  <section class="stock-form-page">
    <header class="page-header">
      <div>
        <h2>Nova saída</h2>
        <p>Estoque / Nova saída</p>
      </div>
      <button type="button" class="secondary" @click="goOverview">
        Voltar
      </button>
    </header>

    <form class="card" @submit.prevent="submitForm">
      <label for="search-product">Buscar produto</label>
      <input
        id="search-product"
        v-model="productSearch"
        type="text"
        placeholder="Pesquise por nome, SKU ou código de barras"
        @input="onSearchProduct"
      />

      <label for="product-id">Produto</label>
      <select
        id="product-id"
        v-model="form.product_id"
        @change="onProductChange"
      >
        <option value="">Selecione um produto</option>
        <option
          v-for="option in products"
          :key="option.id"
          :value="String(option.id)"
        >
          {{ option.label }}
        </option>
      </select>

      <div class="grid">
        <div>
          <strong>Saldo disponível</strong>
          <p>{{ formattedCurrentStock }}</p>
        </div>
        <div>
          <strong>Novo saldo previsto</strong>
          <p :class="{ danger: projectedStock < 0 }">
            {{ formattedProjectedStock }}
          </p>
        </div>
      </div>

      <label for="quantity">Quantidade da saída</label>
      <input
        id="quantity"
        v-model="form.quantity"
        type="text"
        placeholder="Ex.: 3 ou 1,500"
      />

      <label for="reason">Motivo</label>
      <select id="reason" v-model="form.reason">
        <option value="">Selecione</option>
        <option v-for="reason in reasons" :key="reason" :value="reason">
          {{ reason }}
        </option>
      </select>

      <label for="notes">Observações</label>
      <textarea
        id="notes"
        v-model="form.notes"
        rows="4"
        placeholder="Observação opcional"
      ></textarea>

      <p v-if="projectedStock < 0" class="danger-text">
        A quantidade informada é maior que o saldo disponível.
      </p>

      <div class="actions">
        <button type="button" class="secondary" @click="goOverview">
          Cancelar
        </button>
        <button
          type="submit"
          class="primary"
          :disabled="submitting || projectedStock < 0"
        >
          Registrar saída
        </button>
      </div>
    </form>
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import StockService from "../../service/StockService";
import { debounce } from "../../utils/debounce";

const router = useRouter();
const route = useRoute();

const reasons = [
  "Consumo interno",
  "Perda",
  "Avaria",
  "Vencimento",
  "Correção",
  "Outro",
];

const form = reactive({
  product_id: route.query.product_id ? String(route.query.product_id) : "",
  quantity: "",
  reason: "",
  notes: "",
});

const productSearch = ref("");
const products = ref([]);
const selectedProduct = ref(null);
const currentStock = ref(0);
const submitting = ref(false);

const parseDecimal = (value) => {
  if (!value) {
    return 0;
  }

  return Number(String(value).replace(/\./g, "").replace(",", ".")) || 0;
};

const formatQuantity = (value, unit) => {
  const fractionDigits = unit?.allows_decimal ? 3 : 0;
  const formatted = new Intl.NumberFormat("pt-BR", {
    minimumFractionDigits: fractionDigits,
    maximumFractionDigits: fractionDigits,
  }).format(Number(value || 0));

  return unit?.abbreviation ? `${formatted} ${unit.abbreviation}` : formatted;
};

const projectedStock = computed(
  () => currentStock.value - parseDecimal(form.quantity)
);

const formattedCurrentStock = computed(() => {
  return formatQuantity(
    currentStock.value,
    selectedProduct.value?.measurement_unit
  );
});

const formattedProjectedStock = computed(() => {
  return formatQuantity(
    projectedStock.value,
    selectedProduct.value?.measurement_unit
  );
});

const fetchProducts = async (search = "") => {
  const response = await StockService.productOptions({
    search: search || undefined,
    per_page: 25,
  });
  products.value = response.data.data || [];

  if (form.product_id) {
    selectedProduct.value =
      products.value.find(
        (item) => String(item.id) === String(form.product_id)
      ) || null;
  }
};

const debouncedProductSearch = debounce(() => {
  fetchProducts(productSearch.value);
}, 350);

const onSearchProduct = () => {
  debouncedProductSearch();
};

const onProductChange = async () => {
  selectedProduct.value =
    products.value.find(
      (item) => String(item.id) === String(form.product_id)
    ) || null;

  if (!form.product_id) {
    currentStock.value = 0;
    return;
  }

  const response = await StockService.getProductStock(form.product_id);
  currentStock.value = Number(response.data.result.quantity || 0);
};

const submitForm = async () => {
  const confirmed = await Swal.fire({
    title: "Confirmação",
    text: "Confirma o registro desta saída de estoque?",
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Confirmar",
    cancelButtonText: "Cancelar",
    html: `<p><strong>Produto:</strong> ${
      selectedProduct.value?.name || "Não informado"
    }</p>
      <p><strong>Saldo anterior:</strong> ${formattedCurrentStock.value}</p>
      <p><strong>Quantidade:</strong> ${form.quantity || "0"}</p>
      <p><strong>Novo saldo:</strong> ${formattedProjectedStock.value}</p>
      <p><strong>Motivo:</strong> ${form.reason || "Não informado"}</p>`,
  });

  if (!confirmed.isConfirmed) {
    return;
  }

  submitting.value = true;

  try {
    await StockService.createExit({
      product_id: Number(form.product_id),
      quantity: form.quantity,
      reason: form.reason,
      notes: form.notes || null,
    });

    await Swal.fire(
      "Sucesso",
      "Saída de estoque registrada com sucesso.",
      "success"
    );
    router.push({ name: "inventory.overview" });
  } catch (error) {
    const message =
      error.response?.data?.message ||
      Object.values(error.response?.data?.errors || {})?.[0]?.[0] ||
      "Não foi possível registrar a saída de estoque.";

    await Swal.fire("Erro", String(message), "error");
  } finally {
    submitting.value = false;
  }
};

const goOverview = () => router.push({ name: "inventory.overview" });

onMounted(async () => {
  await fetchProducts();

  if (form.product_id) {
    await onProductChange();
  }
});
</script>

<style scoped>
.stock-form-page {
  max-width: 760px;
  margin: 0 auto;
}

.page-header {
  margin-bottom: 12px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.page-header p {
  margin: 6px 0 0;
  color: #6b7280;
}

.card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 16px;
  display: grid;
  gap: 10px;
}

.grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  background: #f9fafb;
  border-radius: 8px;
  padding: 10px;
}

.grid p {
  margin: 4px 0 0;
}

.danger {
  color: #b91c1c;
}

.danger-text {
  margin: 4px 0 0;
  color: #b91c1c;
  font-weight: 600;
}

input,
select,
textarea,
button {
  border-radius: 8px;
  border: 1px solid #d1d5db;
  padding: 10px 12px;
  font-size: 14px;
}

button {
  cursor: pointer;
  font-weight: 600;
}

button.primary {
  background: #1d4ed8;
  border-color: #1d4ed8;
  color: #fff;
}

button.secondary {
  background: #fff;
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 8px;
}

@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .grid {
    grid-template-columns: 1fr;
  }

  .actions {
    flex-direction: column;
  }
}
</style>
