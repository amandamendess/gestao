<template>
  <section class="purchases-page">
    <header class="page-header">
      <div>
        <h2>Compras</h2>
        <p>Consulte, confirme e acompanhe as compras registradas.</p>
      </div>
      <button type="button" class="primary" @click="goCreate">
        Nova compra
      </button>
    </header>

    <div class="filters">
      <input
        v-model="filters.search"
        type="text"
        placeholder="Pesquisar por número, fornecedor, produto ou SKU"
        @input="onSearch"
      />
      <select v-model="filters.status" @change="fetchPurchases">
        <option value="">Situação da compra</option>
        <option value="draft">Rascunho</option>
        <option value="ordered">Pedido realizado</option>
        <option value="partially_received">Recebida parcialmente</option>
        <option value="received">Recebida</option>
        <option value="cancelled">Cancelada</option>
      </select>
      <select v-model="filters.payment_status" @change="fetchPurchases">
        <option value="">Situação financeira</option>
        <option value="pending">Pendente</option>
        <option value="partially_paid">Parcialmente paga</option>
        <option value="paid">Paga</option>
        <option value="cancelled">Cancelada</option>
      </select>
      <input v-model="filters.date_from" type="date" @change="fetchPurchases" />
      <input v-model="filters.date_to" type="date" @change="fetchPurchases" />
      <button type="button" class="secondary" @click="clearFilters">
        Limpar filtros
      </button>
    </div>

    <div v-if="error" class="error-box">
      <p>{{ error }}</p>
      <button type="button" class="secondary" @click="fetchPurchases">
        Tentar novamente
      </button>
    </div>

    <div v-if="rows.length" class="table-wrapper">
      <table class="table">
        <thead>
          <tr>
            <th>Número</th>
            <th>Data</th>
            <th>Fornecedor</th>
            <th>Itens</th>
            <th>Total</th>
            <th>Valor pago</th>
            <th>Recebimento</th>
            <th>Situação financeira</th>
            <th>Previsão de entrega</th>
            <th>Ações</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in rows" :key="row.id">
            <td>{{ row.number }}</td>
            <td>{{ formatDate(row.purchase_date) }}</td>
            <td>
              {{
                row.supplier?.trade_name ||
                row.supplier?.name ||
                "Não informado"
              }}
            </td>
            <td>{{ row.items_count || 0 }}</td>
            <td>{{ formatCurrency(row.total) }}</td>
            <td>{{ formatCurrency(row.amount_paid) }}</td>
            <td>
              <span :class="['badge', row.status]">{{ row.status_label }}</span>
            </td>
            <td>{{ row.payment_status_label }}</td>
            <td>{{ formatDate(row.expected_delivery_date) }}</td>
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
                @click="confirmPurchase(row)"
              >
                Confirmar pedido
              </button>
              <button
                v-if="['ordered', 'partially_received'].includes(row.status)"
                type="button"
                class="action"
                @click="goReceive(row.id)"
              >
                Registrar recebimento
              </button>
              <button
                v-if="
                  ['ordered', 'partially_received', 'received'].includes(
                    row.status
                  )
                "
                type="button"
                class="action"
                @click="addPayment(row)"
              >
                Registrar pagamento
              </button>
              <button
                v-if="['draft', 'ordered'].includes(row.status)"
                type="button"
                class="action danger"
                @click="cancelPurchase(row)"
              >
                Cancelar
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-else-if="!loading" class="empty-state">
      <p>{{ emptyMessage }}</p>
      <p v-if="!hasFilters">Registre a primeira compra para começar.</p>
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

    <p v-if="loading">Carregando compras...</p>
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { useRouter } from "vue-router";
import Swal from "sweetalert2";
import PurchaseService from "../../service/PurchaseService";
import { debounce } from "../../utils/debounce";
import { formatCurrencyBRL } from "../../utils/currency";

const router = useRouter();

const filters = reactive({
  search: "",
  status: "",
  payment_status: "",
  date_from: "",
  date_to: "",
  page: 1,
  per_page: 15,
  sort_by: "purchase_date",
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
  () =>
    filters.search ||
    filters.status ||
    filters.payment_status ||
    filters.date_from ||
    filters.date_to
);

const emptyMessage = computed(() =>
  hasFilters.value
    ? "Nenhuma compra encontrada para os filtros informados."
    : "Nenhuma compra registrada."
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

const fetchPurchases = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await PurchaseService.list({
      ...filters,
      search: filters.search || undefined,
      status: filters.status || undefined,
      payment_status: filters.payment_status || undefined,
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
    error.value = "Não foi possível carregar as compras.";
  } finally {
    loading.value = false;
  }
};

const debouncedFetch = debounce(() => {
  filters.page = 1;
  fetchPurchases();
}, 350);

const onSearch = () => {
  debouncedFetch();
};

const clearFilters = () => {
  filters.search = "";
  filters.status = "";
  filters.payment_status = "";
  filters.date_from = "";
  filters.date_to = "";
  filters.page = 1;
  fetchPurchases();
};

const onPerPageChange = () => {
  filters.page = 1;
  fetchPurchases();
};

const goPage = (page) => {
  filters.page = page;
  fetchPurchases();
};

const goCreate = () => router.push({ name: "purchases.create" });
const goShow = (id) => router.push({ name: "purchases.show", params: { id } });
const goEdit = (id) => router.push({ name: "purchases.edit", params: { id } });
const goReceive = (id) =>
  router.push({ name: "purchases.receive", params: { id } });

const confirmPurchase = async (purchase) => {
  const result = await Swal.fire({
    title: "Confirmação",
    text: "Confirma este pedido de compra? O estoque será atualizado somente após o recebimento.",
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Confirmar pedido",
    cancelButtonText: "Voltar",
  });

  if (!result.isConfirmed) {
    return;
  }

  try {
    await PurchaseService.confirm(purchase.id);
    await fetchPurchases();
    await Swal.fire(
      "Sucesso",
      "Pedido de compra confirmado com sucesso.",
      "success"
    );
  } catch (requestError) {
    await Swal.fire(
      "Erro",
      requestError.response?.data?.message ||
        "Não foi possível confirmar o pedido.",
      "error"
    );
  }
};

const cancelPurchase = async (purchase) => {
  const reasonPrompt = await Swal.fire({
    title: "Confirma o cancelamento desta compra?",
    input: "text",
    inputLabel: "Motivo do cancelamento",
    inputPlaceholder: "Informe o motivo do cancelamento",
    showCancelButton: true,
    confirmButtonText: "Cancelar compra",
    cancelButtonText: "Voltar",
  });

  if (!reasonPrompt.isConfirmed) {
    return;
  }

  try {
    await PurchaseService.cancel(purchase.id, {
      reason: reasonPrompt.value || "",
    });
    await fetchPurchases();
    await Swal.fire("Sucesso", "Compra cancelada com sucesso.", "success");
  } catch (requestError) {
    await Swal.fire(
      "Erro",
      requestError.response?.data?.message ||
        "Não foi possível cancelar a compra.",
      "error"
    );
  }
};

const addPayment = async (purchase) => {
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
      <input id="payment_due_date" class="swal2-input" type="date" />
      <input id="payment_installment" class="swal2-input" type="number" min="1" placeholder="Número da parcela" />
      <input id="payment_notes" class="swal2-input" placeholder="Observações" />
    `,
    showCancelButton: true,
    confirmButtonText: "Registrar",
    cancelButtonText: "Cancelar",
    preConfirm: () => {
      const amount = document.getElementById("payment_amount").value;
      const payment_method = document.getElementById("payment_method").value;
      const paid_at = document.getElementById("payment_date").value;
      const due_date = document.getElementById("payment_due_date").value;
      const installment_number = document.getElementById(
        "payment_installment"
      ).value;
      const notes = document.getElementById("payment_notes").value;

      return {
        amount,
        payment_method,
        paid_at,
        due_date,
        installment_number,
        notes,
      };
    },
  });

  if (!valuePrompt.isConfirmed) {
    return;
  }

  try {
    await PurchaseService.addPayment(purchase.id, valuePrompt.value);
    await fetchPurchases();
    await Swal.fire(
      "Sucesso",
      "Pagamento da compra registrado com sucesso.",
      "success"
    );
  } catch (requestError) {
    await Swal.fire(
      "Erro",
      requestError.response?.data?.message ||
        "Não foi possível registrar o pagamento.",
      "error"
    );
  }
};

onMounted(fetchPurchases);
</script>

<style scoped>
.purchases-page {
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
  grid-template-columns: 2fr repeat(5, minmax(0, 1fr));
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
  min-width: 1300px;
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
  color: #111827;
}

.badge.ordered,
.badge.partially_received {
  background: #fef3c7;
  color: #92400e;
}

.badge.received {
  background: #dcfce7;
  color: #166534;
}

.badge.cancelled {
  background: #fee2e2;
  color: #991b1b;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.action {
  border: none;
  background: #e5e7eb;
  color: #1f2937;
  border-radius: 7px;
  padding: 6px 8px;
  cursor: pointer;
}

.action.danger {
  background: #fee2e2;
  color: #991b1b;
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

.empty-state,
.error-box {
  border: 1px dashed #d1d5db;
  border-radius: 12px;
  padding: 18px;
  background: #fff;
}

@media (max-width: 960px) {
  .filters {
    grid-template-columns: 1fr;
  }

  .page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .footer {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
