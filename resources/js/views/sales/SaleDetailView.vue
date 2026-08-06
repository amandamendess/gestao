<template>
  <section class="sale-detail-page">
    <header class="page-header">
      <div>
        <h2>Vendas / Detalhes</h2>
        <p v-if="sale">{{ sale.number }} - {{ sale.status_label }}</p>
      </div>
      <div class="actions">
        <button type="button" class="secondary" @click="goBack">Voltar</button>
        <button v-if="sale?.status === 'draft'" type="button" @click="goEdit">
          Editar
        </button>
        <button
          v-if="sale?.status === 'draft'"
          type="button"
          @click="confirmSale"
        >
          Confirmar
        </button>
        <button
          v-if="
            sale &&
            ['confirmed', 'partially_paid', 'paid'].includes(sale.status)
          "
          type="button"
          class="danger"
          @click="cancelSale"
        >
          Cancelar
        </button>
        <button
          v-if="sale && ['confirmed', 'partially_paid'].includes(sale.status)"
          type="button"
          @click="registerPayment"
        >
          Registrar pagamento
        </button>
      </div>
    </header>

    <div v-if="loading">Carregando detalhes...</div>

    <div v-else-if="sale" class="content">
      <article class="card">
        <h3>Informações da venda</h3>
        <p><strong>Número:</strong> {{ sale.number }}</p>
        <p><strong>Situação:</strong> {{ sale.status_label }}</p>
        <p><strong>Data:</strong> {{ formatDate(sale.sale_date) }}</p>
        <p>
          <strong>Cliente:</strong> {{ sale.customer?.name || "Não informado" }}
        </p>
        <p><strong>Observações:</strong> {{ sale.notes || "Não informado" }}</p>
        <p>
          <strong>Confirmada em:</strong>
          {{ formatDateTime(sale.confirmed_at) }}
        </p>
        <p>
          <strong>Cancelada em:</strong> {{ formatDateTime(sale.cancelled_at) }}
        </p>
        <p>
          <strong>Motivo do cancelamento:</strong>
          {{ sale.cancellation_reason || "Não informado" }}
        </p>
      </article>

      <article class="card">
        <h3>Itens</h3>
        <div class="table-wrapper">
          <table class="table" v-if="sale.items?.length">
            <thead>
              <tr>
                <th>Produto</th>
                <th>Unidade</th>
                <th>Quantidade</th>
                <th>Preço unitário</th>
                <th>Desconto</th>
                <th>Subtotal</th>
                <th>Total</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in sale.items" :key="item.id">
                <td>{{ item.product_name }}</td>
                <td>{{ item.measurement_unit || "Não informado" }}</td>
                <td>{{ item.quantity }}</td>
                <td>{{ formatCurrency(item.unit_price) }}</td>
                <td>{{ formatCurrency(item.discount) }}</td>
                <td>{{ formatCurrency(item.subtotal) }}</td>
                <td>{{ formatCurrency(item.total) }}</td>
              </tr>
            </tbody>
          </table>
          <p v-else>Nenhum item informado.</p>
        </div>
      </article>

      <article class="card">
        <h3>Resumo</h3>
        <p><strong>Subtotal:</strong> {{ formatCurrency(sale.subtotal) }}</p>
        <p><strong>Desconto:</strong> {{ formatCurrency(sale.discount) }}</p>
        <p><strong>Acréscimo:</strong> {{ formatCurrency(sale.surcharge) }}</p>
        <p><strong>Total da venda:</strong> {{ formatCurrency(sale.total) }}</p>
        <p>
          <strong>Valor pago:</strong> {{ formatCurrency(sale.amount_paid) }}
        </p>
        <p>
          <strong>Valor pendente:</strong>
          {{ formatCurrency(sale.pending_amount) }}
        </p>
      </article>

      <article class="card">
        <h3>Pagamentos</h3>
        <div class="table-wrapper">
          <table class="table" v-if="sale.payments?.length">
            <thead>
              <tr>
                <th>Forma de pagamento</th>
                <th>Valor</th>
                <th>Vencimento</th>
                <th>Data do pagamento</th>
                <th>Situação</th>
                <th>Parcela</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="payment in sale.payments" :key="payment.id">
                <td>{{ payment.payment_method_label }}</td>
                <td>{{ formatCurrency(payment.amount) }}</td>
                <td>{{ formatDate(payment.due_date) }}</td>
                <td>{{ formatDateTime(payment.paid_at) }}</td>
                <td>{{ payment.status_label }}</td>
                <td>{{ payment.installment_number || "Não informado" }}</td>
              </tr>
            </tbody>
          </table>
          <p v-else>Nenhum pagamento informado.</p>
        </div>
      </article>

      <article class="card">
        <h3>Histórico de movimentações de estoque relacionadas</h3>
        <p>
          As movimentações desta venda podem ser consultadas em Estoque /
          Movimentações filtrando pelo motivo contendo o número
          {{ sale.number }}.
        </p>
      </article>
    </div>
  </section>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import SaleService from "../../service/SaleService";
import { formatCurrencyBRL } from "../../utils/currency";

const route = useRoute();
const router = useRouter();

const loading = ref(false);
const sale = ref(null);

const formatCurrency = (value) => formatCurrencyBRL(value || 0);

const formatDate = (value) => {
  if (!value) {
    return "Não informado";
  }

  return new Intl.DateTimeFormat("pt-BR", { dateStyle: "short" }).format(
    new Date(`${value}T00:00:00`)
  );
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

const fetchSale = async () => {
  loading.value = true;
  try {
    const response = await SaleService.get(route.params.id);
    sale.value = response.data.result;
  } catch {
    await Swal.fire(
      "Erro",
      "Não foi possível carregar os detalhes da venda.",
      "error"
    );
    router.push({ name: "sales.index" });
  } finally {
    loading.value = false;
  }
};

const goBack = () => router.push({ name: "sales.index" });
const goEdit = () =>
  router.push({ name: "sales.edit", params: { id: route.params.id } });

const confirmSale = async () => {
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
    await SaleService.confirm(route.params.id);
    await fetchSale();
    await Swal.fire("Sucesso", "Venda confirmada com sucesso.", "success");
  } catch (error) {
    await Swal.fire(
      "Erro",
      error.response?.data?.message || "Não foi possível confirmar a venda.",
      "error"
    );
  }
};

const cancelSale = async () => {
  const result = await Swal.fire({
    title:
      "Confirma o cancelamento desta venda? Os produtos serão devolvidos ao estoque.",
    input: "text",
    inputLabel: "Motivo do cancelamento",
    showCancelButton: true,
    confirmButtonText: "Cancelar venda",
    cancelButtonText: "Voltar",
  });

  if (!result.isConfirmed) {
    return;
  }

  try {
    const response = await SaleService.cancel(route.params.id, {
      reason: result.value || "",
    });
    await fetchSale();
    if (response.data.warning) {
      await Swal.fire("Aviso", response.data.warning, "warning");
    }
    await Swal.fire("Sucesso", "Venda cancelada com sucesso.", "success");
  } catch (error) {
    await Swal.fire(
      "Erro",
      error.response?.data?.message || "Não foi possível cancelar a venda.",
      "error"
    );
  }
};

const registerPayment = async () => {
  const dialog = await Swal.fire({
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
      return {
        amount: document.getElementById("payment_amount").value,
        payment_method: document.getElementById("payment_method").value,
        paid_at: document.getElementById("payment_date").value,
      };
    },
  });

  if (!dialog.isConfirmed) {
    return;
  }

  try {
    await SaleService.addPayment(route.params.id, dialog.value);
    await fetchSale();
    await Swal.fire("Sucesso", "Pagamento registrado com sucesso.", "success");
  } catch (error) {
    await Swal.fire(
      "Erro",
      error.response?.data?.message ||
        "Não foi possível registrar o pagamento.",
      "error"
    );
  }
};

onMounted(fetchSale);
</script>

<style scoped>
.sale-detail-page {
  max-width: 1200px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: flex-start;
  margin-bottom: 16px;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

button {
  border: none;
  border-radius: 8px;
  padding: 9px 12px;
  font-weight: 600;
  cursor: pointer;
  background: #1d4ed8;
  color: #fff;
}

button.secondary {
  background: #e5e7eb;
  color: #111827;
}

button.danger {
  background: #ef4444;
}

.content {
  display: grid;
  gap: 12px;
}

.card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 14px;
}

.table-wrapper {
  overflow-x: auto;
}

.table {
  width: 100%;
  min-width: 900px;
  border-collapse: collapse;
}

.table th,
.table td {
  border-bottom: 1px solid #f1f5f9;
  text-align: left;
  padding: 8px;
}

@media (max-width: 900px) {
  .page-header {
    flex-direction: column;
  }
}
</style>
