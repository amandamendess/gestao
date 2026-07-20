<template>
  <section class="customers-page">
    <header class="page-header">
      <div>
        <h2>Clientes</h2>
        <p>Gerencie os clientes cadastrados no ERP.</p>
      </div>
      <button type="button" class="primary" @click="goCreate">
        Novo cliente
      </button>
    </header>

    <div class="filters">
      <input
        v-model="filters.search"
        type="text"
        placeholder="Pesquisar por nome, documento, email ou telefone"
        @input="onSearchInput"
      />

      <select v-model="filters.type" @change="onFilterChange">
        <option value="">Todos os tipos</option>
        <option value="individual">Pessoa física</option>
        <option value="company">Pessoa jurídica</option>
      </select>

      <select v-model="filters.status" @change="onFilterChange">
        <option value="all">Todos status</option>
        <option value="active">Ativos</option>
        <option value="inactive">Inativos</option>
      </select>

      <select v-model="filters.state" @change="onFilterChange">
        <option value="">Todos estados</option>
        <option v-for="uf in states" :key="uf" :value="uf">{{ uf }}</option>
      </select>

      <button type="button" class="secondary" @click="clearFilters">
        Limpar filtros
      </button>
    </div>

    <div v-if="error" class="error-box">
      <p>{{ error }}</p>
      <button type="button" class="secondary" @click="fetchCustomers">
        Tentar novamente
      </button>
    </div>

    <div class="table-wrapper" v-if="rows.length">
      <table class="table">
        <thead>
          <tr>
            <th>Nome</th>
            <th>Tipo</th>
            <th>CPF/CNPJ</th>
            <th>E-mail</th>
            <th>Telefone</th>
            <th>Cidade/UF</th>
            <th>Status</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id">
            <td>{{ row.name }}</td>
            <td>{{ row.type_label }}</td>
            <td>{{ row.formatted_document }}</td>
            <td>{{ row.email || "Não informado" }}</td>
            <td>{{ row.mobile || row.phone || "Não informado" }}</td>
            <td>{{ formatCityState(row) }}</td>
            <td>
              <span :class="['badge', row.status ? 'active' : 'inactive']">
                {{ row.status_label }}
              </span>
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
              <button type="button" class="action danger" @click="remove(row)">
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
        Novo cliente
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
        <span>Pagina {{ meta.current_page }} de {{ meta.last_page }}</span>
        <button
          type="button"
          :disabled="meta.current_page >= meta.last_page || loading"
          @click="goPage(meta.current_page + 1)"
        >
          Próxima
        </button>
      </div>
    </div>

    <p v-if="loading" class="loading">Carregando clientes...</p>
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import Swal from "sweetalert2";
import CustomerService from "../../service/CustomerService";
import { BRAZIL_STATES } from "../../utils/states";
import { debounce } from "../../utils/debounce";

const router = useRouter();

const states = BRAZIL_STATES;

const filters = reactive({
  search: "",
  type: "",
  status: "all",
  state: "",
  page: 1,
  perPage: 15,
  sortBy: "name",
  sortDir: "asc",
});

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
  fetchCustomers();
}, 350);

const emptyMessage = computed(() => {
  if (
    filters.search ||
    filters.type ||
    filters.state ||
    filters.status !== "all"
  ) {
    return "Nenhum cliente encontrado para os filtros informados.";
  }

  return "Nenhum cliente cadastrado. Cadastre o primeiro cliente para comecar.";
});

const fetchCustomers = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await CustomerService.list({
      search: filters.search || undefined,
      type: filters.type || undefined,
      status: filters.status,
      state: filters.state || undefined,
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
    error.value = "Nao foi possivel carregar os clientes.";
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
  fetchCustomers();
};

const onPerPageChange = () => {
  filters.page = 1;
  fetchCustomers();
};

const goPage = (page) => {
  filters.page = page;
  fetchCustomers();
};

const clearFilters = () => {
  filters.search = "";
  filters.type = "";
  filters.status = "all";
  filters.state = "";
  filters.page = 1;
  fetchCustomers();
};

const formatCityState = (row) => {
  if (row.address?.city && row.address?.state) {
    return `${row.address.city}/${row.address.state}`;
  }

  if (row.address?.city) {
    return row.address.city;
  }

  return "Nao informado";
};

const goCreate = () => router.push({ name: "customers.create" });
const goShow = (id) => router.push({ name: "customers.show", params: { id } });
const goEdit = (id) => router.push({ name: "customers.edit", params: { id } });

const toggleStatus = async (row) => {
  const targetStatus = !row.status;
  const message = targetStatus
    ? "Deseja realmente ativar este cliente?"
    : "Deseja realmente inativar este cliente?";

  const confirmed = await Swal.fire({
    title: "Confirmacao",
    text: message,
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Confirmar",
    cancelButtonText: "Cancelar",
  });

  if (!confirmed.isConfirmed) {
    return;
  }

  try {
    await CustomerService.changeStatus(row.id, targetStatus);
    await fetchCustomers();
    Swal.fire(
      "Sucesso",
      targetStatus
        ? "Cliente ativado com sucesso."
        : "Cliente inativado com sucesso.",
      "success"
    );
  } catch (requestError) {
    Swal.fire("Erro", "Nao foi possivel alterar o status do cliente.", "error");
  }
};

const remove = async (row) => {
  const confirmed = await Swal.fire({
    title: "Excluir cliente",
    text: "Tem certeza de que deseja excluir este cliente? Esta acao removera o cliente das listagens, mas mantera o historico.",
    icon: "warning",
    showCancelButton: true,
    confirmButtonText: "Excluir",
    cancelButtonText: "Cancelar",
  });

  if (!confirmed.isConfirmed) {
    return;
  }

  try {
    await CustomerService.remove(row.id);
    await fetchCustomers();
    Swal.fire("Sucesso", "Cliente excluido com sucesso.", "success");
  } catch (requestError) {
    Swal.fire("Erro", "Nao foi possivel excluir o cliente.", "error");
  }
};

onMounted(fetchCustomers);
</script>

<style scoped>
.customers-page {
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
  grid-template-columns: 2fr repeat(4, minmax(0, 1fr));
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
  border-radius: 10px;
  background: #fff;
}

.table {
  width: 100%;
  border-collapse: collapse;
  min-width: 900px;
}

.table th,
.table td {
  border-bottom: 1px solid #f1f5f9;
  text-align: left;
  padding: 10px;
  font-size: 14px;
}

.badge {
  padding: 4px 8px;
  border-radius: 999px;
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
  gap: 6px;
}

button {
  border: none;
  border-radius: 8px;
  padding: 8px 12px;
  font-weight: 600;
  cursor: pointer;
}

.primary {
  background: #1d4ed8;
  color: #fff;
}

.secondary,
.action {
  background: #e5e7eb;
  color: #111827;
}

.action.danger {
  background: #fee2e2;
  color: #991b1b;
}

.error-box {
  margin-bottom: 12px;
  border: 1px solid #fecaca;
  background: #fee2e2;
  border-radius: 10px;
  padding: 10px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.empty-state {
  border: 1px dashed #cbd5e1;
  background: #fff;
  border-radius: 12px;
  padding: 24px;
  display: grid;
  gap: 10px;
}

.footer {
  margin-top: 12px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}

.pagination {
  display: flex;
  align-items: center;
  gap: 8px;
}

.loading {
  margin-top: 12px;
  color: #6b7280;
}

@media (max-width: 1024px) {
  .filters {
    grid-template-columns: 1fr 1fr;
  }

  .footer {
    flex-direction: column;
    align-items: flex-start;
  }
}

@media (max-width: 640px) {
  .page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .filters {
    grid-template-columns: 1fr;
  }

  .actions {
    flex-wrap: wrap;
  }
}
</style>
