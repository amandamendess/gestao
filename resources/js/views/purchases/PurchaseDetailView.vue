<template>
  <section class="purchase-detail-page">
    <header class="page-header">
      <div>
        <h2>Compras / Detalhes</h2>
        <p v-if="purchase">
          {{ purchase.number }} - {{ purchase.status_label }}
        </p>
      </div>
      <div class="actions">
        <button type="button" class="secondary" @click="goBack">Voltar</button>
        <button
          v-if="purchase?.status === 'draft'"
          type="button"
          @click="goEdit"
        >
          Editar
        </button>
        <button
          v-if="purchase?.status === 'draft'"
          type="button"
          @click="confirmPurchase"
        >
          Confirmar pedido
        </button>
        <button
          v-if="
            purchase &&
            ['ordered', 'partially_received'].includes(purchase.status)
          "
          type="button"
          @click="goReceive"
        >
          Registrar recebimento
        </button>
      </div>
    </header>

    <div v-if="loading">Carregando detalhes...</div>

    <div v-else-if="purchase" class="content">
      <article class="card">
        <h3>Informações da compra</h3>
        <p><strong>Número:</strong> {{ purchase.number }}</p>
        <p><strong>Situação da compra:</strong> {{ purchase.status_label }}</p>
        <p>
          <strong>Situação financeira:</strong>
          {{ purchase.payment_status_label }}
        </p>
        <p><strong>Data:</strong> {{ formatDate(purchase.purchase_date) }}</p>
        <p>
          <strong>Previsão de entrega:</strong>
          {{ formatDate(purchase.expected_delivery_date) }}
        </p>
        <p>
          <strong>Fornecedor:</strong>
          {{
            purchase.supplier?.trade_name ||
            purchase.supplier?.name ||
            "Não informado"
          }}
        </p>
        <p>
          <strong>Observações:</strong> {{ purchase.notes || "Não informado" }}
        </p>
        <p>
          <strong>Confirmada em:</strong>
          {{ formatDateTime(purchase.confirmed_at) }}
        </p>
        <p>
          <strong>Recebida em:</strong>
          {{ formatDateTime(purchase.received_at) }}
        </p>
        <p>
          <strong>Cancelada em:</strong>
          {{ formatDateTime(purchase.cancelled_at) }}
        </p>
        <p>
          <strong>Motivo do cancelamento:</strong>
          {{ purchase.cancellation_reason || "Não informado" }}
        </p>
      </article>

      <article class="card">
        <h3>Itens</h3>
        <div class="table-wrapper">
          <table class="table" v-if="purchase.items?.length">
            <thead>
              <tr>
                <th>Produto</th>
                <th>Unidade</th>
                <th>Quantidade</th>
                <th>Recebida</th>
                <th>Pendente</th>
                <th>Custo unitário</th>
                <th>Desconto</th>
                <th>Subtotal</th>
                <th>Total</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in purchase.items" :key="item.id">
                <td>{{ item.product_name }}</td>
                <td>{{ item.measurement_unit || "Não informado" }}</td>
                <td>{{ item.quantity }}</td>
                <td>{{ item.received_quantity }}</td>
                <td>{{ item.pending_quantity }}</td>
                <td>{{ formatCurrency(item.unit_cost) }}</td>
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
        <p>
          <strong>Subtotal:</strong> {{ formatCurrency(purchase.subtotal) }}
        </p>
        <p>
          <strong>Desconto:</strong> {{ formatCurrency(purchase.discount) }}
        </p>
        <p>
          <strong>Acréscimo:</strong> {{ formatCurrency(purchase.surcharge) }}
        </p>
        <p><strong>Frete:</strong> {{ formatCurrency(purchase.freight) }}</p>
        <p>
          <strong>Total da compra:</strong> {{ formatCurrency(purchase.total) }}
        </p>
        <p>
          <strong>Valor pago:</strong>
          {{ formatCurrency(purchase.amount_paid) }}
        </p>
        <p>
          <strong>Valor pendente:</strong>
          {{ formatCurrency(purchase.pending_amount) }}
        </p>
      </article>

      <article class="card">
        <h3>Pagamentos</h3>
        <div class="table-wrapper">
          <table class="table" v-if="purchase.payments?.length">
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
              <tr v-for="payment in purchase.payments" :key="payment.id">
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
        <h3>Movimentações de estoque relacionadas</h3>
        <p>
          As entradas relacionadas podem ser consultadas em Estoque /
          Movimentações filtrando pelo motivo contendo o número
          {{ purchase.number }}.
        </p>
      </article>
    </div>
  </section>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import PurchaseService from "../../service/PurchaseService";
import { formatCurrencyBRL } from "../../utils/currency";

const route = useRoute();
const router = useRouter();

const loading = ref(false);
const purchase = ref(null);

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

const fetchPurchase = async () => {
  loading.value = true;

  try {
    const response = await PurchaseService.get(route.params.id);
    purchase.value = response.data.result;
  } catch {
    await Swal.fire(
      "Erro",
      "Não foi possível carregar os detalhes da compra.",
      "error"
    );
    router.push({ name: "purchases.index" });
  } finally {
    loading.value = false;
  }
};

const goBack = () => router.push({ name: "purchases.index" });
const goEdit = () =>
  router.push({ name: "purchases.edit", params: { id: route.params.id } });
const goReceive = () =>
  router.push({ name: "purchases.receive", params: { id: route.params.id } });

const confirmPurchase = async () => {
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
    await PurchaseService.confirm(route.params.id);
    await fetchPurchase();
    await Swal.fire(
      "Sucesso",
      "Pedido de compra confirmado com sucesso.",
      "success"
    );
  } catch (error) {
    await Swal.fire(
      "Erro",
      error.response?.data?.message || "Não foi possível confirmar o pedido.",
      "error"
    );
  }
};

onMounted(fetchPurchase);
</script>

<style scoped>
.purchase-detail-page {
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
