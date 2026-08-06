<template>
  <section class="stock-page">
    <header class="page-header">
      <div>
        <h2>Estoque</h2>
        <p>Visão geral de saldo atual por produto.</p>
      </div>
      <div class="header-actions">
        <button type="button" class="primary" @click="goToEntry">
          Registrar entrada
        </button>
        <button type="button" class="secondary" @click="goToMovements">
          Movimentações
        </button>
      </div>
    </header>

    <div class="summary-grid">
      <article class="summary-card">
        <h3>Total de produtos</h3>
        <strong>{{ formatInteger(summary.total_products) }}</strong>
      </article>
      <article class="summary-card danger">
        <h3>Produtos sem estoque</h3>
        <strong>{{ formatInteger(summary.out_of_stock) }}</strong>
      </article>
      <article class="summary-card warning">
        <h3>Produtos com estoque baixo</h3>
        <strong>{{ formatInteger(summary.low_stock) }}</strong>
      </article>
      <article class="summary-card success">
        <h3>Produtos com estoque normal</h3>
        <strong>{{ formatInteger(summary.normal) }}</strong>
      </article>
    </div>

    <div class="filters">
      <input
        v-model="filters.search"
        type="text"
        placeholder="Pesquisar por produto, SKU, código de barras ou categoria"
        @input="onSearchInput"
      />

      <select v-model="filters.categoryId" @change="onFilterChange">
        <option value="">Todas as categorias</option>
        <option
          v-for="category in categories"
          :key="category.id"
          :value="String(category.id)"
        >
          {{ category.name }}
        </option>
      </select>

      <select v-model="filters.measurementUnitId" @change="onFilterChange">
        <option value="">Todas as unidades</option>
        <option
          v-for="unit in measurementUnits"
          :key="unit.id"
          :value="String(unit.id)"
        >
          {{ unit.name }} ({{ unit.abbreviation }})
        </option>
      </select>

      <select v-model="filters.stockStatus" @change="onFilterChange">
        <option value="all">Situação: todas</option>
        <option value="out_of_stock">Sem estoque</option>
        <option value="low_stock">Estoque baixo</option>
        <option value="normal">Normal</option>
      </select>

      <select v-model="filters.productStatus" @change="onFilterChange">
        <option value="all">Status do produto: todos</option>
        <option value="active">Ativo</option>
        <option value="inactive">Inativo</option>
      </select>

      <button type="button" class="secondary" @click="clearFilters">
        Limpar filtros
      </button>
    </div>

    <div v-if="error" class="error-box">
      <p>{{ error }}</p>
      <button type="button" class="secondary" @click="fetchOverview">
        Tentar novamente
      </button>
    </div>

    <div v-if="rows.length" class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>Produto</th>
            <th>SKU</th>
            <th>Categoria</th>
            <th>Unidade</th>
            <th>Saldo atual</th>
            <th>Estoque mínimo</th>
            <th>Situação</th>
            <!-- <th>Atualizado em</th> -->
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id">
            <td>{{ row.product?.name || "Não informado" }}</td>
            <td>{{ row.product?.sku || "Não informado" }}</td>
            <td>{{ row.category?.name || "Não informado" }}</td>
            <td>
              <template v-if="row.measurement_unit">
                {{ row.measurement_unit.name }} ({{
                  row.measurement_unit.abbreviation
                }})
              </template>
              <template v-else>Não informado</template>
            </td>
            <td>{{ formatQuantity(row.quantity, row.measurement_unit) }}</td>
            <td>
              {{ formatQuantity(row.minimum_stock, row.measurement_unit) }}
            </td>
            <td>
              <span :class="['badge', row.stock_status]">{{
                row.stock_status_label
              }}</span>
            </td>
            <!-- <td>{{ formatDateTime(row.updated_at) }}</td> -->
            <td class="actions">
              <button
                type="button"
                class="action"
                @click="goToEntry(row.product?.id)"
              >
                Cadastrar
              </button>
              <button
                type="button"
                class="action"
                @click="goToExit(row.product?.id)"
              >
                Saída
              </button>
              <button
                type="button"
                class="action"
                @click="goToAdjustment(row.product?.id)"
              >
                Editar
              </button>
              <button
                type="button"
                class="action"
                @click="goToMovements(row.product?.id)"
              >
                Histórico
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-else-if="!loading" class="empty-state">
      <p>{{ emptyMessage }}</p>
      <p v-if="!hasFilters" class="hint">
        Cadastre produtos antes de utilizar o controle de estoque.
      </p>
    </div>

    <div class="footer" v-if="meta.total">
      <div class="meta">
        <span>{{ meta.from || 0 }}-{{ meta.to || 0 }} de {{ meta.total }}</span>
      </div>
      <div class="pagination">
        <select v-model.number="filters.perPage" @change="onPerPageChange">
          <option :value="10">10</option>
          <option :value="15">15</option>
          <option :value="25">25</option>
          <option :value="50">50</option>
        </select>
        <button
          type="button"
          :disabled="meta.current_page <= 1 || loading"
          @click="goPage(meta.current_page - 1)"
        >
          Anterior
        </button>
        <span>Página {{ meta.current_page }} de {{ meta.last_page }}</span>
        <button
          type="button"
          :disabled="meta.current_page >= meta.last_page || loading"
          @click="goPage(meta.current_page + 1)"
        >
          Próxima
        </button>
      </div>
    </div>

    <p v-if="loading" class="loading">Carregando estoque...</p>
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import ProductCategoryService from "../../service/ProductCategoryService";
import MeasurementUnitService from "../../service/MeasurementUnitService";
import StockService from "../../service/StockService";
import { debounce } from "../../utils/debounce";

const router = useRouter();

const filters = reactive({
  search: "",
  categoryId: "",
  measurementUnitId: "",
  stockStatus: "all",
  productStatus: "all",
  page: 1,
  perPage: 15,
  sortBy: "product_name",
  sortDir: "asc",
});

const rows = ref([]);
const categories = ref([]);
const measurementUnits = ref([]);
const loading = ref(false);
const error = ref("");
const summary = reactive({
  total_products: 0,
  out_of_stock: 0,
  low_stock: 0,
  normal: 0,
});
const meta = reactive({
  current_page: 1,
  last_page: 1,
  from: 0,
  to: 0,
  total: 0,
});

const debouncedFetch = debounce(() => {
  fetchOverview();
}, 350);

const hasFilters = computed(() => {
  return (
    filters.search ||
    filters.categoryId ||
    filters.measurementUnitId ||
    filters.stockStatus !== "all" ||
    filters.productStatus !== "all"
  );
});

const emptyMessage = computed(() => {
  if (hasFilters.value) {
    return "Nenhum produto encontrado para os filtros informados.";
  }

  return "Nenhum produto cadastrado.";
});

const formatInteger = (value) => {
  return new Intl.NumberFormat("pt-BR").format(Number(value || 0));
};

const formatQuantity = (value, unit) => {
  const allowsDecimal = Boolean(unit?.allows_decimal);
  const fractionDigits = allowsDecimal ? 3 : 0;
  const formatted = new Intl.NumberFormat("pt-BR", {
    minimumFractionDigits: fractionDigits,
    maximumFractionDigits: fractionDigits,
  }).format(Number(value || 0));

  return unit?.abbreviation ? `${formatted} ${unit.abbreviation}` : formatted;
};

const formatDateTime = (value) => {
  if (!value) {
    return "Não informado";
  }

  return new Intl.DateTimeFormat("pt-BR", {
    dateStyle: "short",
    timeStyle: "short",
  }).format(new Date(value));
};

const fetchFilterOptions = async () => {
  const [categoriesResponse, unitsResponse] = await Promise.all([
    ProductCategoryService.list({
      status: "active",
      per_page: 50,
      sort_by: "name",
      sort_dir: "asc",
    }),
    MeasurementUnitService.list({
      status: "active",
      per_page: 50,
      sort_by: "name",
      sort_dir: "asc",
    }),
  ]);

  categories.value = categoriesResponse.data.data || [];
  measurementUnits.value = unitsResponse.data.data || [];
};

const fetchOverview = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await StockService.overview({
      search: filters.search || undefined,
      category_id: filters.categoryId || undefined,
      measurement_unit_id: filters.measurementUnitId || undefined,
      stock_status: filters.stockStatus,
      product_status: filters.productStatus,
      page: filters.page,
      per_page: filters.perPage,
      sort_by: filters.sortBy,
      sort_dir: filters.sortDir,
    });

    rows.value = response.data.data || [];

    const responseMeta = response.data.meta || {};
    meta.current_page = responseMeta.current_page || 1;
    meta.last_page = responseMeta.last_page || 1;
    meta.from = responseMeta.from || 0;
    meta.to = responseMeta.to || 0;
    meta.total = responseMeta.total || 0;

    const responseSummary = response.data.summary || {};
    summary.total_products = Number(responseSummary.total_products || 0);
    summary.out_of_stock = Number(responseSummary.out_of_stock || 0);
    summary.low_stock = Number(responseSummary.low_stock || 0);
    summary.normal = Number(responseSummary.normal || 0);
  } catch {
    error.value = "Não foi possível carregar o estoque.";
  } finally {
    loading.value = false;
  }
};

const onSearchInput = () => {
  filters.page = 1;
  debouncedFetch();
};

const onFilterChange = () => {
  filters.page = 1;
  fetchOverview();
};

const onPerPageChange = () => {
  filters.page = 1;
  fetchOverview();
};

const goPage = (page) => {
  filters.page = page;
  fetchOverview();
};

const clearFilters = () => {
  filters.search = "";
  filters.categoryId = "";
  filters.measurementUnitId = "";
  filters.stockStatus = "all";
  filters.productStatus = "all";
  filters.page = 1;
  fetchOverview();
};

const goToMovements = (productId = null) => {
  router.push({
    name: "inventory.movements",
    query: productId ? { product_id: String(productId) } : undefined,
  });
};

const goToEntry = (productId = null) => {
  router.push({
    name: "inventory.entry",
    query: productId ? { product_id: String(productId) } : undefined,
  });
};

const goToExit = (productId = null) => {
  router.push({
    name: "inventory.exit",
    query: productId ? { product_id: String(productId) } : undefined,
  });
};

const goToAdjustment = (productId = null) => {
  router.push({
    name: "inventory.adjustment",
    query: productId ? { product_id: String(productId) } : undefined,
  });
};

onMounted(async () => {
  try {
    await fetchFilterOptions();
  } catch {
    // A visão geral deve continuar funcionando mesmo sem as opções de filtro.
  }

  await fetchOverview();
});
</script>

<style scoped>
.stock-page {
  max-width: 1400px;
  margin: 0 auto;
}

.page-header {
  margin-bottom: 18px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.page-header p {
  margin: 6px 0 0;
  color: #6b7280;
}

.header-actions {
  display: flex;
  gap: 8px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 16px;
}

.summary-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 12px;
}

.summary-card h3 {
  margin: 0 0 8px;
  color: #374151;
  font-size: 14px;
}

.summary-card strong {
  font-size: 24px;
}

.summary-card.danger {
  border-color: #fecaca;
}

.summary-card.warning {
  border-color: #fde68a;
}

.summary-card.success {
  border-color: #bbf7d0;
}

.filters {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 8px;
  margin-bottom: 12px;
}

.filters input,
.filters select,
.filters button,
.footer select,
.footer button,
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

.table-wrapper {
  overflow-x: auto;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
}

.table {
  width: 100%;
  border-collapse: collapse;
  min-width: 1200px;
}

.table th,
.table td {
  border-bottom: 1px solid #f3f4f6;
  padding: 10px;
  text-align: left;
  font-size: 14px;
}

.badge {
  border-radius: 999px;
  padding: 4px 10px;
  font-size: 12px;
  font-weight: 700;
  display: inline-block;
}

.badge.out_of_stock {
  background: #fee2e2;
  color: #991b1b;
}

.badge.low_stock {
  background: #fef3c7;
  color: #92400e;
}

.badge.normal {
  background: #dcfce7;
  color: #166534;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.action {
  background: #fff;
  border: 1px solid #d1d5db;
  color: #111827;
  border-radius: 6px;
  padding: 6px 10px;
  font-size: 12px;
}

.error-box,
.empty-state {
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #fff;
  padding: 16px;
}

.error-box {
  border-color: #fecaca;
  background: #fef2f2;
  color: #991b1b;
  margin-bottom: 10px;
}

.hint {
  margin: 8px 0 0;
  color: #6b7280;
}

.footer {
  margin-top: 12px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.pagination {
  display: flex;
  align-items: center;
  gap: 8px;
}

.loading {
  margin-top: 10px;
  color: #6b7280;
}

@media (max-width: 1024px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .filters {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .summary-grid,
  .filters {
    grid-template-columns: 1fr;
  }

  .header-actions {
    width: 100%;
    display: grid;
    grid-template-columns: 1fr;
  }

  .footer {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
