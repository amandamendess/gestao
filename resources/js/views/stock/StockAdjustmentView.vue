<template>
  <section class="stock-form-page">
    <header class="page-header">
      <div>
        <h2>Ajuste de estoque</h2>
        <p>Estoque / Ajuste</p>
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
          <strong>Saldo atual</strong>
          <p>{{ formattedCurrentStock }}</p>
        </div>
        <div>
          <strong>Diferença</strong>
          <p>{{ differenceLabel }}</p>
        </div>
      </div>

      <label for="new-stock">Novo saldo</label>
      <input
        id="new-stock"
        v-model="form.new_stock"
        type="text"
        placeholder="Ex.: 12 ou 8,500"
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

      <div class="actions">
        <button type="button" class="secondary" @click="goOverview">
          Cancelar
        </button>
        <button type="submit" class="primary" :disabled="submitting">
          Editar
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
  "Contagem de inventário",
  "Correção de cadastro",
  "Divergência física",
  "Outro",
];

const form = reactive({
  product_id: route.query.product_id ? String(route.query.product_id) : "",
  new_stock: "",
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

const formattedCurrentStock = computed(() => {
  return formatQuantity(
    currentStock.value,
    selectedProduct.value?.measurement_unit
  );
});

const differenceValue = computed(() => {
  return parseDecimal(form.new_stock) - currentStock.value;
});

const differenceLabel = computed(() => {
  const difference = differenceValue.value;

  if (difference > 0) {
    return `+${difference.toLocaleString("pt-BR", {
      maximumFractionDigits: 3,
    })}`;
  }

  if (difference < 0) {
    return difference.toLocaleString("pt-BR", { maximumFractionDigits: 3 });
  }

  return "0";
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
    form.new_stock = "";
    return;
  }

  const response = await StockService.getProductStock(form.product_id);
  currentStock.value = Number(response.data.result.quantity || 0);
  form.new_stock = String(response.data.result.quantity || "0");
};

const submitForm = async () => {
  const confirmed = await Swal.fire({
    title: "Confirmação",
    text: "Confirma o ajuste do saldo deste produto?",
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Confirmar",
    cancelButtonText: "Cancelar",
    html: `<p><strong>Produto:</strong> ${
      selectedProduct.value?.name || "Não informado"
    }</p>
      <p><strong>Saldo anterior:</strong> ${formattedCurrentStock.value}</p>
      <p><strong>Quantidade:</strong> ${differenceLabel.value}</p>
      <p><strong>Novo saldo:</strong> ${form.new_stock || "0"}</p>
      <p><strong>Motivo:</strong> ${form.reason || "Não informado"}</p>`,
  });

  if (!confirmed.isConfirmed) {
    return;
  }

  submitting.value = true;

  try {
    await StockService.createAdjustment({
      product_id: Number(form.product_id),
      new_stock: form.new_stock,
      reason: form.reason,
      notes: form.notes || null,
    });

    await Swal.fire("Sucesso", "Estoque ajustado com sucesso.", "success");
    router.push({ name: "inventory.overview" });
  } catch (error) {
    const message =
      error.response?.data?.message ||
      Object.values(error.response?.data?.errors || {})?.[0]?.[0] ||
      "Não foi possível editar o estoque.";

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
