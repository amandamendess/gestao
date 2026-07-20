<template>
  <section class="products-page">
    <header class="page-header">
      <div>
        <h2>Produtos</h2>
        <p>Gerencie os produtos cadastrados no ERP.</p>
      </div>
      <button type="button" class="primary" @click="goCreate">
        Novo produto
      </button>
    </header>

    <div class="filters">
      <input
        v-model="filters.search"
        type="text"
        placeholder="Pesquisar por nome, SKU ou código de barras"
        @input="onSearchInput"
      />

      <select v-model="filters.productCategoryId" @change="onFilterChange">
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

      <select v-model="filters.status" @change="onFilterChange">
        <option value="all">Todos os status</option>
        <option value="active">Ativos</option>
        <option value="inactive">Inativos</option>
      </select>

      <input
        v-model="filters.minPrice"
        type="text"
        placeholder="Preço mín."
        @input="onPriceInput"
      />

      <input
        v-model="filters.maxPrice"
        type="text"
        placeholder="Preço máx."
        @input="onPriceInput"
      />

      <button type="button" class="secondary" @click="clearFilters">
        Limpar filtros
      </button>
    </div>

    <div v-if="error" class="error-box">
      <p>{{ error }}</p>
      <button type="button" class="secondary" @click="fetchProducts">
        Tentar novamente
      </button>
    </div>

    <div class="table-wrapper" v-if="rows.length">
      <table class="table">
        <thead>
          <tr>
            <th>Produto</th>
            <th>SKU</th>
            <th>Categoria</th>
            <th>Unidade</th>
            <th>Preço de custo</th>
            <th>Preço de venda</th>
            <th>Estoque mínimo</th>
            <th>Status</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id">
            <td>{{ row.name }}</td>
            <td>{{ row.sku }}</td>
            <td>{{ row.category?.name || "Não informado" }}</td>
            <td>
              {{ row.measurement_unit?.name || "Não informado" }}
              <template v-if="row.measurement_unit?.abbreviation">
                ({{ row.measurement_unit.abbreviation }})
              </template>
            </td>
            <td>{{ formatCurrencyBRL(row.cost_price) }}</td>
            <td>{{ formatCurrencyBRL(row.sale_price) }}</td>
            <td>{{ formatStock(row.minimum_stock) }}</td>
            <td>
              <span :class="['badge', row.status ? 'active' : 'inactive']">{{
                row.status_label
              }}</span>
            </td>
            <td class="actions">
              <button type="button" class="action" @click="goShow(row.id)">
                Visualizar
              </button>
              <button type="button" class="action" @click="goEdit(row.id)">
                Editar
              </button>
              <button type="button" class="action" @click="toggleStatus(row)">
                {{ row.status ? "Inativar" : "Ativar" }}
              </button>
              <button
                type="button"
                class="action danger"
                aria-label="Excluir produto"
                @click="remove(row)"
              >
                Excluir
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-else-if="!loading" class="empty-state">
      <p>{{ emptyMessage }}</p>
      <button type="button" class="primary" @click="goCreate">
        Novo produto
      </button>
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

    <p v-if="loading" class="loading">Carregando produtos...</p>
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import Swal from "sweetalert2";
import ProductCategoryService from "../../service/ProductCategoryService";
import MeasurementUnitService from "../../service/MeasurementUnitService";
import ProductService from "../../service/ProductService";
import { debounce } from "../../utils/debounce";
import { formatCurrencyBRL, normalizeDecimalInput } from "../../utils/currency";

const router = useRouter();

const filters = reactive({
  search: "",
  productCategoryId: "",
  measurementUnitId: "",
  status: "all",
  minPrice: "",
  maxPrice: "",
  page: 1,
  perPage: 15,
  sortBy: "name",
  sortDir: "asc",
});

const categories = ref([]);
const measurementUnits = ref([]);
const rows = ref([]);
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
  fetchProducts();
}, 350);

const emptyMessage = computed(() => {
  const hasFilter =
    filters.search ||
    filters.productCategoryId ||
    filters.measurementUnitId ||
    filters.status !== "all" ||
    filters.minPrice ||
    filters.maxPrice;

  if (hasFilter) {
    return "Nenhum produto encontrado para os filtros informados.";
  }

  return "Nenhum produto cadastrado. Cadastre o primeiro produto para começar.";
});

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

const fetchProducts = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await ProductService.list({
      search: filters.search || undefined,
      product_category_id: filters.productCategoryId || undefined,
      measurement_unit_id: filters.measurementUnitId || undefined,
      status: filters.status,
      min_price: normalizeDecimalInput(filters.minPrice, 2) ?? undefined,
      max_price: normalizeDecimalInput(filters.maxPrice, 2) ?? undefined,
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
  } catch (requestError) {
    error.value = "Não foi possível carregar os produtos.";
  } finally {
    loading.value = false;
  }
};

const formatStock = (value) => {
  const parsed = Number(value || 0);
  return new Intl.NumberFormat("pt-BR", {
    minimumFractionDigits: 0,
    maximumFractionDigits: 3,
  }).format(parsed);
};

const onSearchInput = () => {
  filters.page = 1;
  debouncedFetch();
};

const onPriceInput = () => {
  filters.page = 1;
  debouncedFetch();
};

const onFilterChange = () => {
  filters.page = 1;
  fetchProducts();
};

const onPerPageChange = () => {
  filters.page = 1;
  fetchProducts();
};

const goPage = (page) => {
  filters.page = page;
  fetchProducts();
};

const clearFilters = () => {
  filters.search = "";
  filters.productCategoryId = "";
  filters.measurementUnitId = "";
  filters.status = "all";
  filters.minPrice = "";
  filters.maxPrice = "";
  filters.page = 1;
  fetchProducts();
};

const goCreate = () => router.push({ name: "products.create" });
const goShow = (id) => router.push({ name: "products.show", params: { id } });
const goEdit = (id) => router.push({ name: "products.edit", params: { id } });

const toggleStatus = async (row) => {
  const targetStatus = !row.status;
  const confirmed = await Swal.fire({
    title: "Confirmação",
    text: targetStatus
      ? "Deseja realmente ativar este produto?"
      : "Deseja realmente inativar este produto?",
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Confirmar",
    cancelButtonText: "Cancelar",
  });

  if (!confirmed.isConfirmed) {
    return;
  }

  try {
    await ProductService.changeStatus(row.id, targetStatus);
    await fetchProducts();
    await Swal.fire(
      "Sucesso",
      targetStatus
        ? "Produto ativado com sucesso."
        : "Produto inativado com sucesso.",
      "success"
    );
  } catch (requestError) {
    await Swal.fire(
      "Erro",
      "Não foi possível alterar o status do produto.",
      "error"
    );
  }
};

const remove = async (row) => {
  const confirmed = await Swal.fire({
    title: "Excluir produto",
    text: "Tem certeza de que deseja excluir este produto? O produto será removido das listagens, mas seu histórico será mantido.",
    icon: "warning",
    showCancelButton: true,
    confirmButtonText: "Excluir",
    cancelButtonText: "Cancelar",
  });

  if (!confirmed.isConfirmed) {
    return;
  }

  try {
    await ProductService.remove(row.id);

    if (rows.value.length === 1 && meta.current_page > 1) {
      filters.page = meta.current_page - 1;
    }

    await fetchProducts();
    await Swal.fire("Sucesso", "Produto excluído com sucesso.", "success");
  } catch (requestError) {
    await Swal.fire("Erro", "Não foi possível excluir o produto.", "error");
  }
};

onMounted(async () => {
  try {
    await fetchFilterOptions();
  } catch {
    // opções são de apoio, a listagem pode ser carregada mesmo com falha parcial.
  }

  await fetchProducts();
});
</script>

<style scoped>
.products-page {
  max-width: 1400px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 18px;
}

.page-header h2 {
  margin: 0;
}

.page-header p {
  margin: 4px 0 0;
  color: #6b7280;
}

.filters {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
  margin-bottom: 14px;
}

input,
select {
  width: 100%;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 9px 10px;
}

.table-wrapper {
  overflow-x: auto;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #fff;
}

.table {
  width: 100%;
  border-collapse: collapse;
  min-width: 1100px;
}

.table th,
.table td {
  padding: 10px 12px;
  border-bottom: 1px solid #f3f4f6;
  vertical-align: top;
}

.table th {
  text-align: left;
  font-size: 13px;
  color: #374151;
  background: #f9fafb;
}

.badge {
  display: inline-flex;
  align-items: center;
  border-radius: 9999px;
  padding: 4px 8px;
  font-size: 12px;
  font-weight: 600;
}

.badge.active {
  background: #dcfce7;
  color: #166534;
}

.badge.inactive {
  background: #fee2e2;
  color: #991b1b;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.action {
  border: 1px solid #d1d5db;
  background: #fff;
  border-radius: 6px;
  padding: 6px 8px;
  font-size: 12px;
  cursor: pointer;
}

.action.danger {
  border-color: #fecaca;
  color: #b91c1c;
}

.primary,
.secondary {
  border: none;
  border-radius: 8px;
  padding: 10px 12px;
  font-weight: 600;
  cursor: pointer;
}

.primary {
  background: #1d4ed8;
  color: #fff;
}

.secondary {
  background: #e5e7eb;
  color: #111827;
}

.loading,
.error-box,
.empty-state,
.footer {
  margin-top: 12px;
}

.error-box {
  border: 1px solid #fecaca;
  background: #fee2e2;
  color: #991b1b;
  border-radius: 8px;
  padding: 10px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.error-box p,
.empty-state p,
.loading {
  margin: 0;
}

.empty-state {
  border: 1px dashed #d1d5db;
  border-radius: 8px;
  padding: 16px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.footer {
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

.pagination select {
  width: auto;
}

@media (max-width: 900px) {
  .page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .filters {
    grid-template-columns: 1fr;
  }

  .empty-state {
    flex-direction: column;
    align-items: flex-start;
  }

  .footer {
    flex-direction: column;
    align-items: flex-start;
  }

  .pagination {
    flex-wrap: wrap;
  }
}
</style>
