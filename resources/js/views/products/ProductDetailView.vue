<template>
  <section class="products-detail-page">
    <header class="page-header">
      <div>
        <h2>Detalhes do produto</h2>
        <p>Visualize os dados completos do produto.</p>
      </div>
      <div class="header-actions">
        <button type="button" class="secondary" @click="goBack">Voltar</button>
        <button type="button" class="primary" @click="goEdit">Editar</button>
      </div>
    </header>

    <p v-if="loading" class="loading">Carregando produto...</p>

    <article v-else-if="product" class="card">
      <h3>{{ product.name }}</h3>
      <p class="subline">SKU: {{ product.sku }}</p>

      <div class="grid">
        <div>
          <strong>Código de barras</strong>
          <p>{{ product.barcode || "Não informado" }}</p>
        </div>
        <div>
          <strong>Status</strong>
          <p>{{ product.status_label || "Não informado" }}</p>
        </div>
        <div>
          <strong>Categoria</strong>
          <p>{{ product.category?.name || "Não informado" }}</p>
        </div>
        <div>
          <strong>Unidade de medida</strong>
          <p>
            <template v-if="product.measurement_unit">
              {{ product.measurement_unit.name }} ({{
                product.measurement_unit.abbreviation
              }})
            </template>
            <template v-else>Não informado</template>
          </p>
        </div>
        <div>
          <strong>Preço de custo</strong>
          <p>{{ formatCurrencyBRL(product.cost_price) }}</p>
        </div>
        <div>
          <strong>Preço de venda</strong>
          <p>{{ formatCurrencyBRL(product.sale_price) }}</p>
        </div>
        <div>
          <strong>Margem estimada</strong>
          <p>{{ marginLabel }}</p>
        </div>
        <div>
          <strong>Estoque mínimo</strong>
          <p>{{ formatStock(product.minimum_stock) }}</p>
        </div>
      </div>

      <h4>Descrição</h4>
      <p>{{ product.description || "Não informado" }}</p>

      <h4>Estoque</h4>
      <div class="grid">
        <div>
          <strong>Saldo atual</strong>
          <p>
            {{
              formatQuantity(product.current_stock, product.measurement_unit)
            }}
          </p>
        </div>
        <div>
          <strong>Estoque mínimo</strong>
          <p>
            {{
              formatQuantity(product.minimum_stock, product.measurement_unit)
            }}
          </p>
        </div>
        <div>
          <strong>Situação do estoque</strong>
          <p>{{ product.stock_status_label || "Não informado" }}</p>
        </div>
      </div>

      <div class="stock-actions">
        <button type="button" class="secondary" @click="goStockEntry">
          Cadastrar
        </button>
        <button type="button" class="secondary" @click="goStockExit">
          Saída
        </button>
        <button type="button" class="secondary" @click="goStockAdjustment">
          Editar
        </button>
        <button type="button" class="secondary" @click="goStockMovements">
          Ver histórico completo
        </button>
      </div>

      <h4>Últimas movimentações</h4>
      <div v-if="product.recent_stock_movements?.length" class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Data</th>
              <th>Tipo</th>
              <th>Quantidade</th>
              <th>Saldo anterior</th>
              <th>Novo saldo</th>
              <th>Motivo</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="movement in product.recent_stock_movements"
              :key="movement.id"
            >
              <td>{{ formatDate(movement.created_at) }}</td>
              <td>{{ movement.type_label }}</td>
              <td>
                {{
                  formatQuantity(movement.quantity, product.measurement_unit)
                }}
              </td>
              <td>
                {{
                  formatQuantity(
                    movement.previous_stock,
                    product.measurement_unit
                  )
                }}
              </td>
              <td>
                {{
                  formatQuantity(movement.new_stock, product.measurement_unit)
                }}
              </td>
              <td>{{ movement.reason || "Não informado" }}</td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else>Nenhuma movimentação encontrada.</p>

      <h4>Observações</h4>
      <p>{{ product.notes || "Não informado" }}</p>

      <div class="dates">
        <small>Criado em: {{ formatDate(product.created_at) }}</small>
        <small>Atualizado em: {{ formatDate(product.updated_at) }}</small>
      </div>
    </article>
  </section>
</template>

<script setup>
import { computed, onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import ProductService from "../../service/ProductService";
import { formatCurrencyBRL } from "../../utils/currency";

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const product = ref(null);

const formatDate = (value) => {
  if (!value) {
    return "Não informado";
  }

  return new Intl.DateTimeFormat("pt-BR", {
    dateStyle: "short",
    timeStyle: "short",
  }).format(new Date(value));
};

const formatQuantity = (value, unit) => {
  const parsed = Number(value || 0);
  const fractionDigits = unit?.allows_decimal ? 3 : 0;
  const formatted = new Intl.NumberFormat("pt-BR", {
    minimumFractionDigits: fractionDigits,
    maximumFractionDigits: fractionDigits,
  }).format(parsed);

  return unit?.abbreviation ? `${formatted} ${unit.abbreviation}` : formatted;
};

const marginLabel = computed(() => {
  if (!product.value) {
    return "Não informado";
  }

  const cost = Number(product.value.cost_price || 0);
  const sale = Number(product.value.sale_price || 0);
  const marginValue = sale - cost;

  if (cost <= 0) {
    return `${formatCurrencyBRL(marginValue)} • Margem não calculada`;
  }

  const marginPercent = (marginValue / cost) * 100;
  return `${formatCurrencyBRL(marginValue)} • ${marginPercent.toFixed(2)}%`;
});

const loadProduct = async () => {
  loading.value = true;

  try {
    const response = await ProductService.get(route.params.id);
    product.value = response.data.result;
  } catch {
    await Swal.fire("Erro", "Produto não encontrado.", "error");
    await router.replace({ name: "products.index" });
  } finally {
    loading.value = false;
  }
};

const goBack = () => router.push({ name: "products.index" });
const goEdit = () =>
  router.push({ name: "products.edit", params: { id: route.params.id } });
const goStockEntry = () =>
  router.push({
    name: "inventory.entry",
    query: { product_id: String(route.params.id) },
  });
const goStockExit = () =>
  router.push({
    name: "inventory.exit",
    query: { product_id: String(route.params.id) },
  });
const goStockAdjustment = () =>
  router.push({
    name: "inventory.adjustment",
    query: { product_id: String(route.params.id) },
  });
const goStockMovements = () =>
  router.push({
    name: "inventory.movements",
    query: { product_id: String(route.params.id) },
  });

onMounted(loadProduct);
</script>

<style scoped>
.products-detail-page {
  max-width: 1000px;
  margin: 0 auto;
}

.page-header {
  margin-bottom: 16px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.page-header h2 {
  margin: 0;
}

.page-header p {
  margin: 6px 0 0;
  color: #6b7280;
}

.header-actions {
  display: flex;
  gap: 8px;
}

button {
  border: none;
  border-radius: 8px;
  padding: 10px 12px;
  font-weight: 600;
  cursor: pointer;
}

button.primary {
  background: #1d4ed8;
  color: #fff;
}

button.secondary {
  background: #e5e7eb;
  color: #111827;
}

.card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 18px;
}

.stock-actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
  margin: 10px 0;
}

.table-wrapper {
  overflow-x: auto;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  margin-bottom: 8px;
}

.table {
  width: 100%;
  border-collapse: collapse;
  min-width: 700px;
}

.table th,
.table td {
  padding: 10px;
  border-bottom: 1px solid #f3f4f6;
  text-align: left;
  font-size: 14px;
}

.subline {
  color: #6b7280;
}

.grid {
  margin: 14px 0;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.grid p {
  margin: 6px 0 0;
}

h4 {
  margin: 12px 0 6px;
}

.dates {
  margin-top: 14px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  color: #6b7280;
}

.loading {
  color: #6b7280;
}

@media (max-width: 768px) {
  .page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .grid {
    grid-template-columns: 1fr;
  }

  .stock-actions {
    grid-template-columns: 1fr;
  }
}
</style>
