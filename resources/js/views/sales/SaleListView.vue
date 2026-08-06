<template>
  <section class="sales-page">
    <header class="page-header">
      <div>
        <h2>Vendas</h2>
        <p>Consulte, confirme e acompanhe as vendas registradas.</p>
      </div>
      <button type="button" class="primary" @click="goCreate">
        Nova venda
      </button>
    </header>

    <div class="filters">
      <input
        v-model="filters.search"
        type="text"
        placeholder="Pesquisar por número, cliente, produto ou SKU"
        @input="onSearch"
      />
      <select v-model="filters.status" @change="fetchSales">
        <option value="">Todas as situações</option>
        <option value="draft">Rascunho</option>
        <option value="confirmed">Confirmada</option>
        <option value="partially_paid">Parcialmente paga</option>
        <option value="paid">Paga</option>
        <option value="cancelled">Cancelada</option>
      </select>
      <input v-model="filters.date_from" type="date" @change="fetchSales" />
      <input v-model="filters.date_to" type="date" @change="fetchSales" />
      <button type="button" class="secondary" @click="clearFilters">
        Limpar filtros
      </button>
    </div>

    <div v-if="error" class="error-box">
      <p>{{ error }}</p>
      <button type="button" class="secondary" @click="fetchSales">
        Tentar novamente
      </button>
    </div>

    <div v-if="rows.length" class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>Número</th>
            <th>Data</th>
            <th>Cliente</th>
            <th>Itens</th>
            <th>Total</th>
            <th>Valor pago</th>
            <th>Situação</th>
            <th>Usuário</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id">
            <td>{{ row.number }}</td>
            <td>{{ formatDate(row.sale_date) }}</td>
            <td>{{ row.customer?.name || "Não informado" }}</td>
            <td>{{ row.items_count || 0 }}</td>
            <td>{{ formatCurrency(row.total) }}</td>
            <td>{{ formatCurrency(row.amount_paid) }}</td>
            <td>
              <span :class="['badge', row.status]">{{ row.status_label }}</span>
            </td>
            <td>{{ row.created_by?.name || "Não informado" }}</td>
            <td class="actions">
              <button type="button" class="action" @click="goShow(row.id)">
                Visualizar
              </button>
              <button
                v-if="row.status === 'draft'"
                type="button"
                class="action"
                @click="goEdit(row.id)"
              >
                Editar rascunho
              </button>
              <button
                v-if="row.status === 'draft'"
                type="button"
                class="action"
                @click="confirmSale(row)"
              >
                Confirmar
              </button>
              <button
                v-if="
                  ['confirmed', 'partially_paid', 'paid'].includes(row.status)
                "
                type="button"
                class="action danger"
                @click="cancelSale(row)"
              >
                Cancelar
              </button>
              <button
                v-if="['confirmed', 'partially_paid'].includes(row.status)"
                type="button"
                class="action"
                @click="addPayment(row)"
              >
                Registrar pagamento
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-else-if="!loading" class="empty-state">
      <p>{{ emptyMessage }}</p>
      <p v-if="!hasFilters">Registre a primeira venda para começar.</p>
    </div>

    <div class="footer" v-if="meta.total">
      <div>{{ meta.from || 0 }}-{{ meta.to || 0 }} de {{ meta.total }}</div>
      <div class="pagination">
        <select v-model.number="filters.per_page" @change="onPerPageChange">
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

    <p v-if="loading">Carregando vendas...</p>
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import Swal from "sweetalert2";
import SaleService from "../../service/SaleService";
import { debounce } from "../../utils/debounce";
import { formatCurrencyBRL } from "../../utils/currency";

const router = useRouter();

const filters = reactive({
  search: "",
  status: "",
  date_from: "",
  date_to: "",
  page: 1,
  per_page: 15,
  sort_by: "sale_date",
  sort_dir: "desc",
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

const hasFilters = computed(
  () => filters.search || filters.status || filters.date_from || filters.date_to
);
const emptyMessage = computed(() =>
  hasFilters.value
    ? "Nenhuma venda encontrada para os filtros informados."
    : "Nenhuma venda registrada."
);

const formatCurrency = (value) => formatCurrencyBRL(value || 0);

const formatDate = (value) => {
  if (!value) {
    return "Não informado";
  }

  return new Intl.DateTimeFormat("pt-BR", { dateStyle: "short" }).format(
    new Date(`${value}T00:00:00`)
  );
};

const fetchSales = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await SaleService.list({
      ...filters,
      search: filters.search || undefined,
      status: filters.status || undefined,
      date_from: filters.date_from || undefined,
      date_to: filters.date_to || undefined,
    });

    rows.value = response.data.data || [];

    const responseMeta = response.data.meta || {};
    meta.current_page = responseMeta.current_page || 1;
    meta.last_page = responseMeta.last_page || 1;
    meta.from = responseMeta.from || 0;
    meta.to = responseMeta.to || 0;
    meta.total = responseMeta.total || 0;
  } catch {
    error.value = "Não foi possível carregar as vendas.";
  } finally {
    loading.value = false;
  }
};

const debouncedFetch = debounce(() => {
  filters.page = 1;
  fetchSales();
}, 350);

const onSearch = () => {
  debouncedFetch();
};

const clearFilters = () => {
  filters.search = "";
  filters.status = "";
  filters.date_from = "";
  filters.date_to = "";
  filters.page = 1;
  fetchSales();
};

const onPerPageChange = () => {
  filters.page = 1;
  fetchSales();
};

const goPage = (page) => {
  filters.page = page;
  fetchSales();
};

const goCreate = () => router.push({ name: "sales.create" });
const goShow = (id) => router.push({ name: "sales.show", params: { id } });
const goEdit = (id) => router.push({ name: "sales.edit", params: { id } });

const confirmSale = async (sale) => {
  const result = await Swal.fire({
    title: "Confirmação",
    text: "Confirma esta venda? Após a confirmação, o estoque será atualizado e os itens não poderão ser alterados.",
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Confirmar venda",
    cancelButtonText: "Voltar",
  });

  if (!result.isConfirmed) {
    return;
  }

  try {
    await SaleService.confirm(sale.id);
    await fetchSales();
    await Swal.fire("Sucesso", "Venda confirmada com sucesso.", "success");
  } catch (requestError) {
    await Swal.fire(
      "Erro",
      requestError.response?.data?.message ||
        "Não foi possível confirmar a venda.",
      "error"
    );
  }
};

const cancelSale = async (sale) => {
  const reasonPrompt = await Swal.fire({
    title:
      "Confirma o cancelamento desta venda? Os produtos serão devolvidos ao estoque.",
    input: "text",
    inputLabel: "Motivo do cancelamento",
    inputPlaceholder: "Informe o motivo do cancelamento",
    showCancelButton: true,
    confirmButtonText: "Cancelar venda",
    cancelButtonText: "Voltar",
  });

  if (!reasonPrompt.isConfirmed) {
    return;
  }

  try {
    const response = await SaleService.cancel(sale.id, {
      reason: reasonPrompt.value || "",
    });
    await fetchSales();
    if (response.data.warning) {
      await Swal.fire("Aviso", response.data.warning, "warning");
    }
    await Swal.fire("Sucesso", "Venda cancelada com sucesso.", "success");
  } catch (requestError) {
    await Swal.fire(
      "Erro",
      requestError.response?.data?.message ||
        "Não foi possível cancelar a venda.",
      "error"
    );
  }
};

const addPayment = async (sale) => {
  const valuePrompt = await Swal.fire({
    title: "Registrar pagamento",
    html: `
      <input id="payment_amount" class="swal2-input" placeholder="Valor" />
      <select id="payment_method" class="swal2-select">
        <option value="cash">Dinheiro</option>
        <option value="pix">PIX</option>
        <option value="credit_card">Cartão de crédito</option>
        <option value="debit_card">Cartão de débito</option>
        <option value="bank_transfer">Transferência bancária</option>
        <option value="bank_slip">Boleto bancário</option>
        <option value="other">Outro</option>
      </select>
      <input id="payment_date" class="swal2-input" type="date" />
    `,
    showCancelButton: true,
    confirmButtonText: "Registrar",
    cancelButtonText: "Cancelar",
    preConfirm: () => {
      const amount = document.getElementById("payment_amount").value;
      const payment_method = document.getElementById("payment_method").value;
      const paid_at = document.getElementById("payment_date").value;

      return { amount, payment_method, paid_at };
    },
  });

  if (!valuePrompt.isConfirmed) {
    return;
  }

  try {
    await SaleService.addPayment(sale.id, valuePrompt.value);
    await fetchSales();
    await Swal.fire("Sucesso", "Pagamento registrado com sucesso.", "success");
  } catch (requestError) {
    await Swal.fire(
      "Erro",
      requestError.response?.data?.message ||
        "Não foi possível registrar o pagamento.",
      "error"
    );
  }
};

onMounted(fetchSales);
</script>

<style scoped>
.sales-page {
  max-width: 1400px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
  margin-bottom: 16px;
}

.filters {
  display: grid;
  grid-template-columns: 2fr repeat(4, minmax(0, 1fr));
  gap: 8px;
  margin-bottom: 12px;
}

.table-wrapper {
  overflow-x: auto;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: white;
}

.table {
  width: 100%;
  border-collapse: collapse;
  min-width: 1150px;
}

.table th,
.table td {
  border-bottom: 1px solid #f1f5f9;
  padding: 10px;
  text-align: left;
}

.badge {
  padding: 4px 8px;
  border-radius: 999px;
  font-size: 12px;
  font-weight: 600;
}

.badge.draft {
  background: #e5e7eb;
  color: #374151;
}

.badge.confirmed {
  background: #dbeafe;
  color: #1d4ed8;
}

.badge.partially_paid {
  background: #fef3c7;
  color: #92400e;
}

.badge.paid {
  background: #dcfce7;
  color: #166534;
}

.badge.cancelled {
  background: #fee2e2;
  color: #991b1b;
}

.actions {
  display: flex;
  gap: 6px;
  flex-wrap: wrap;
}

button {
  border: none;
  border-radius: 8px;
  padding: 8px 10px;
  cursor: pointer;
  font-weight: 600;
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
  background: #ef4444;
  color: #fff;
}

.footer {
  margin-top: 12px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.pagination {
  display: flex;
  gap: 8px;
  align-items: center;
}

.error-box {
  margin-bottom: 12px;
  border: 1px solid #fecaca;
  color: #991b1b;
  background: #fee2e2;
  border-radius: 10px;
  padding: 10px;
}

.empty-state {
  border: 1px dashed #d1d5db;
  border-radius: 12px;
  padding: 16px;
  color: #6b7280;
}

input,
select {
  width: 100%;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 9px 10px;
}

@media (max-width: 920px) {
  .filters {
    grid-template-columns: 1fr;
  }

  .footer {
    flex-direction: column;
    align-items: flex-start;
    gap: 8px;
  }
}
</style>
