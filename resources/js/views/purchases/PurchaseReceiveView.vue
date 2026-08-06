<template>
  <section class="purchase-receive-page">
    <header class="page-header">
      <h2>Compras / Recebimento</h2>
      <p v-if="purchase">
        {{ purchase.number }} -
        {{ purchase.supplier?.trade_name || purchase.supplier?.name }}
      </p>
    </header>

    <div v-if="loading">Carregando compra...</div>

    <div v-else-if="purchase" class="card">
      <p><strong>Número da compra:</strong> {{ purchase.number }}</p>
      <p>
        <strong>Fornecedor:</strong>
        {{
          purchase.supplier?.trade_name ||
          purchase.supplier?.name ||
          "Não informado"
        }}
      </p>
      <p>
        <strong>Data da compra:</strong>
        {{ formatDate(purchase.purchase_date) }}
      </p>
      <p>
        <strong>Previsão de entrega:</strong>
        {{ formatDate(purchase.expected_delivery_date) }}
      </p>

      <div class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Produto</th>
              <th>Quantidade comprada</th>
              <th>Quantidade já recebida</th>
              <th>Quantidade pendente</th>
              <th>Quantidade a receber</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in receiptItems" :key="item.purchase_item_id">
              <td>{{ item.product_name }}</td>
              <td>{{ item.quantity }}</td>
              <td>{{ item.received_quantity }}</td>
              <td>{{ item.pending_quantity }}</td>
              <td>
                <input
                  type="number"
                  min="0"
                  :step="item.allows_decimal ? '0.001' : '1'"
                  v-model="item.receive_quantity"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="options">
        <label>
          <input type="checkbox" v-model="updateProductCost" />
          Atualizar preço de custo do produto com base nesta compra
        </label>
      </div>

      <div class="actions">
        <button type="button" class="secondary" @click="goBack">Voltar</button>
        <button type="button" @click="receivePurchase">
          Confirmar recebimento
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import PurchaseService from "../../service/PurchaseService";

const route = useRoute();
const router = useRouter();

const loading = ref(false);
const purchase = ref(null);
const receiptItems = ref([]);
const updateProductCost = ref(true);

const formatDate = (value) => {
  if (!value) {
    return "Não informado";
  }

  return new Intl.DateTimeFormat("pt-BR", { dateStyle: "short" }).format(
    new Date(`${value}T00:00:00`)
  );
};

const loadPurchase = async () => {
  loading.value = true;

  try {
    const response = await PurchaseService.get(route.params.id);
    const data = response.data.result;

    if (!["ordered", "partially_received"].includes(data.status)) {
      await Swal.fire(
        "Aviso",
        "Somente compras com pedido realizado ou recebidas parcialmente podem registrar recebimento.",
        "warning"
      );
      router.push({ name: "purchases.show", params: { id: route.params.id } });
      return;
    }

    purchase.value = data;
    receiptItems.value = (data.items || []).map((item) => ({
      purchase_item_id: item.id,
      product_name: item.product_name,
      quantity: item.quantity,
      received_quantity: item.received_quantity,
      pending_quantity: item.pending_quantity,
      allows_decimal: item.product?.measurement_unit?.allows_decimal || false,
      receive_quantity: item.pending_quantity,
    }));
  } catch {
    await Swal.fire(
      "Erro",
      "Não foi possível carregar a compra para recebimento.",
      "error"
    );
    router.push({ name: "purchases.index" });
  } finally {
    loading.value = false;
  }
};

const receivePurchase = async () => {
  const result = await Swal.fire({
    title: "Confirmação",
    text: "Confirma o recebimento desta compra? Os produtos serão adicionados ao estoque.",
    icon: "question",
    showCancelButton: true,
    confirmButtonText: "Confirmar recebimento",
    cancelButtonText: "Voltar",
  });

  if (!result.isConfirmed) {
    return;
  }

  try {
    const payloadItems = receiptItems.value
      .filter((item) => Number(item.receive_quantity || 0) > 0)
      .map((item) => ({
        purchase_item_id: item.purchase_item_id,
        receive_quantity: item.receive_quantity,
      }));

    await PurchaseService.receive(route.params.id, {
      update_product_cost: updateProductCost.value,
      items: payloadItems,
    });

    await Swal.fire(
      "Sucesso",
      "Compra recebida e estoque atualizado com sucesso.",
      "success"
    );
    router.push({ name: "purchases.show", params: { id: route.params.id } });
  } catch (error) {
    await Swal.fire(
      "Erro",
      error.response?.data?.message ||
        "Não foi possível registrar o recebimento.",
      "error"
    );
  }
};

const goBack = () => {
  router.push({ name: "purchases.show", params: { id: route.params.id } });
};

onMounted(loadPurchase);
</script>

<style scoped>
.purchase-receive-page {
  max-width: 1200px;
  margin: 0 auto;
}

.card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 16px;
}

.table-wrapper {
  overflow-x: auto;
  margin: 12px 0;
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

.table input {
  width: 120px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 6px 8px;
}

.options {
  margin: 10px 0 14px;
}

.actions {
  display: flex;
  justify-content: flex-end;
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

@media (max-width: 800px) {
  .actions {
    flex-direction: column-reverse;
  }

  .actions button {
    width: 100%;
  }
}
</style>
