<template>
  <section class="stock-page">
    <header class="page-header">
      <div>
        <h2>Movimentações de estoque</h2>
        <p>Histórico completo de entradas, saídas e ajustes.</p>
      </div>
      <button type="button" class="secondary" @click="goOverview">
        Voltar para estoque
      </button>
    </header>

    <div class="info-box">
      Movimentações de estoque não podem ser editadas. Utilize um ajuste para
      corrigir o saldo.
    </div>

    <div class="filters">
      <input
        v-model="filters.search"
        type="text"
        placeholder="Pesquisar por produto, SKU, motivo ou observações"
        @input="onSearchInput"
      />

      <select v-model="filters.type" @change="onFilterChange">
        <option value="">Todos os tipos</option>
        <option value="entry">Entrada</option>
        <option value="exit">Saída</option>
        <option value="adjustment">Ajuste</option>
      </select>

      <select v-model="filters.productId" @change="onFilterChange">
        <option value="">Todos os produtos</option>
        <option
          v-for="option in productOptions"
          :key="option.id"
          :value="String(option.id)"
        >
          {{ option.name }} — {{ option.sku }}
        </option>
      </select>

      <input v-model="filters.dateFrom" type="date" @change="onFilterChange" />
      <input v-model="filters.dateTo" type="date" @change="onFilterChange" />

      <input
        v-model="filters.userId"
        type="number"
        min="1"
        placeholder="Código do usuário"
        @input="onFilterChange"
      />

      <button type="button" class="secondary" @click="clearFilters">
        Limpar filtros
      </button>
    </div>

    <div v-if="error" class="error-box">
      <p>{{ error }}</p>
      <button type="button" class="secondary" @click="fetchMovements">
        Tentar novamente
      </button>
    </div>

    <div v-if="rows.length" class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>Data</th>
            <th>Produto</th>
            <th>Tipo</th>
            <th>Quantidade</th>
            <th>Saldo anterior</th>
            <th>Novo saldo</th>
            <th>Motivo</th>
            <th>Usuário</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id">
            <td>{{ formatDateTime(row.created_at) }}</td>
            <td>{{ row.product?.name || "Não informado" }}</td>
            <td>{{ row.type_label }}</td>
            <td>{{ formatQuantity(row.quantity, row.measurement_unit) }}</td>
            <td>
              {{ formatQuantity(row.previous_stock, row.measurement_unit) }}
            </td>
            <td>{{ formatQuantity(row.new_stock, row.measurement_unit) }}</td>
            <td>{{ row.reason || "Não informado" }}</td>
            <td>{{ row.user?.name || "Não informado" }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-else-if="!loading" class="empty-state">
      <p>Nenhuma movimentação encontrada.</p>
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

    <p v-if="loading" class="loading">Carregando movimentações...</p>
  </section>
</template>

<script setup>
import { onMounted, reactive, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import StockService from "../../service/StockService";
import { debounce } from "../../utils/debounce";

const route = useRoute();
const router = useRouter();

const filters = reactive({
  search: "",
  productId: route.query.product_id ? String(route.query.product_id) : "",
  type: route.query.type ? String(route.query.type) : "",
  dateFrom: "",
  dateTo: "",
  userId: "",
  page: 1,
  perPage: 15,
  sortBy: "created_at",
  sortDir: "desc",
});

const rows = ref([]);
const productOptions = ref([]);
const loading = ref(false);
const error = ref("");
const meta = reactive({
  current_page: 1,
  last_page: 1,
  from: 0,
  to: 0,
  total: 0,
});

const debouncedFetch = debounce(() => {
  fetchMovements();
}, 350);

const formatDateTime = (value) => {
  if (!value) {
    return "Não informado";
  }

  return new Intl.DateTimeFormat("pt-BR", {
    dateStyle: "short",
    timeStyle: "short",
  }).format(new Date(value));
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

const fetchProductOptions = async () => {
  const response = await StockService.productOptions({ per_page: 50 });
  productOptions.value = response.data.data || [];
};

const fetchMovements = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await StockService.movements({
      search: filters.search || undefined,
      product_id: filters.productId || undefined,
      type: filters.type || undefined,
      date_from: filters.dateFrom || undefined,
      date_to: filters.dateTo || undefined,
      user_id: filters.userId || undefined,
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
  } catch {
    error.value = "Não foi possível carregar as movimentações de estoque.";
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
  fetchMovements();
};

const onPerPageChange = () => {
  filters.page = 1;
  fetchMovements();
};

const goPage = (page) => {
  filters.page = page;
  fetchMovements();
};

const clearFilters = () => {
  filters.search = "";
  filters.productId = "";
  filters.type = "";
  filters.dateFrom = "";
  filters.dateTo = "";
  filters.userId = "";
  filters.page = 1;
  fetchMovements();
};

const goOverview = () => router.push({ name: "inventory.overview" });

onMounted(async () => {
  try {
    await fetchProductOptions();
  } catch {
    // Falha das opções não impede o carregamento da listagem.
  }

  await fetchMovements();
});
</script>

<style scoped>
.stock-page {
  max-width: 1400px;
  margin: 0 auto;
}

.page-header {
  margin-bottom: 12px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.page-header p {
  margin: 6px 0 0;
  color: #6b7280;
}

.filters {
  margin: 12px 0;
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 8px;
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

button.secondary {
  background: #fff;
}

.info-box {
  border: 1px solid #fde68a;
  background: #fffbeb;
  color: #92400e;
  border-radius: 12px;
  padding: 12px;
}

.error-box {
  border: 1px solid #fecaca;
  background: #fef2f2;
  color: #991b1b;
  border-radius: 12px;
  padding: 16px;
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
  min-width: 980px;
}

.table th,
.table td {
  border-bottom: 1px solid #f3f4f6;
  padding: 10px;
  text-align: left;
  font-size: 14px;
}

.empty-state {
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #fff;
  padding: 16px;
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
  .filters {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .filters {
    grid-template-columns: 1fr;
  }

  .footer {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
