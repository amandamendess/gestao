<template>
  <form class="purchase-form" @submit.prevent="emit('submit')">
    <section class="section">
      <h3>Informações da compra</h3>
      <div class="grid three">
        <div class="field">
          <label for="purchase_date">Data da compra</label>
          <input
            id="purchase_date"
            type="date"
            :value="modelValue.purchase_date"
            @input="updateField('purchase_date', $event.target.value)"
          />
          <small v-if="errors.purchase_date" class="error">{{
            errors.purchase_date
          }}</small>
        </div>

        <div class="field">
          <label for="expected_delivery_date">Previsão de entrega</label>
          <input
            id="expected_delivery_date"
            type="date"
            :value="modelValue.expected_delivery_date"
            @input="updateField('expected_delivery_date', $event.target.value)"
          />
        </div>

        <div class="field">
          <label for="supplier_search">Fornecedor</label>
          <input
            id="supplier_search"
            type="text"
            placeholder="Pesquisar por nome, nome fantasia, CPF, CNPJ, e-mail ou contato"
            :value="supplierSearch"
            @input="onSupplierSearch"
          />
          <select
            :value="modelValue.supplier_id || ''"
            @change="
              updateField('supplier_id', parseInteger($event.target.value))
            "
          >
            <option value="">Selecione um fornecedor</option>
            <option
              v-for="supplier in supplierOptions"
              :key="supplier.id"
              :value="supplier.id"
            >
              {{ supplier.label }}
            </option>
          </select>
          <small v-if="errors.supplier_id" class="error">{{
            errors.supplier_id
          }}</small>
        </div>
      </div>

      <div class="field">
        <label for="notes">Observações</label>
        <textarea
          id="notes"
          rows="3"
          :value="modelValue.notes"
          @input="updateField('notes', $event.target.value)"
        />
      </div>
    </section>

    <section class="section">
      <h3>Produtos</h3>
      <div class="add-product">
        <input
          type="text"
          placeholder="Pesquisar por nome, SKU ou código de barras"
          :value="productSearch"
          @input="onProductSearch"
        />
        <select v-model="selectedProductId">
          <option value="">Selecione um produto</option>
          <option
            v-for="product in productOptions"
            :key="product.id"
            :value="String(product.id)"
          >
            {{ product.label }}
          </option>
        </select>
        <button type="button" class="secondary" @click="addProduct">
          Adicionar produto
        </button>
      </div>

      <div class="table-wrapper" v-if="modelValue.items.length">
        <table class="table">
          <thead>
            <tr>
              <th>Produto</th>
              <th>Unidade</th>
              <th>Quantidade</th>
              <th>Custo unitário</th>
              <th>Desconto</th>
              <th>Subtotal</th>
              <th>Total</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="(item, index) in modelValue.items"
              :key="item.product_id"
            >
              <td>{{ item.product_name }}</td>
              <td>{{ item.measurement_unit || "Não informado" }}</td>
              <td>
                <input
                  type="number"
                  min="0"
                  :step="item.allows_decimal ? '0.001' : '1'"
                  :value="item.quantity"
                  @input="updateItem(index, 'quantity', $event.target.value)"
                />
              </td>
              <td>
                <input
                  type="text"
                  :value="item.unit_cost"
                  @input="updateItem(index, 'unit_cost', $event.target.value)"
                />
              </td>
              <td>
                <input
                  type="text"
                  :value="item.discount"
                  @input="updateItem(index, 'discount', $event.target.value)"
                />
              </td>
              <td>{{ previewItemSubtotal(item) }}</td>
              <td>{{ previewItemTotal(item) }}</td>
              <td>
                <button type="button" class="danger" @click="removeItem(index)">
                  Remover
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else class="empty">Nenhum produto adicionado.</p>
      <small v-if="errors.items" class="error">{{ errors.items }}</small>
    </section>

    <section class="section">
      <h3>Valores</h3>
      <div class="grid three">
        <div class="field">
          <label for="discount">Desconto geral</label>
          <input
            id="discount"
            type="text"
            :value="modelValue.discount"
            @input="updateField('discount', $event.target.value)"
            placeholder="R$ 0,00"
          />
          <small v-if="errors.discount" class="error">{{
            errors.discount
          }}</small>
        </div>
        <div class="field">
          <label for="surcharge">Acréscimo</label>
          <input
            id="surcharge"
            type="text"
            :value="modelValue.surcharge"
            @input="updateField('surcharge', $event.target.value)"
            placeholder="R$ 0,00"
          />
          <small v-if="errors.surcharge" class="error">{{
            errors.surcharge
          }}</small>
        </div>
        <div class="field">
          <label for="freight">Frete</label>
          <input
            id="freight"
            type="text"
            :value="modelValue.freight"
            @input="updateField('freight', $event.target.value)"
            placeholder="R$ 0,00"
          />
          <small v-if="errors.freight" class="error">{{
            errors.freight
          }}</small>
        </div>
      </div>

      <div class="summary">
        <p>
          Subtotal dos itens:
          <strong>{{ formatCurrency(preview.subtotal) }}</strong>
        </p>
        <p>
          Descontos dos itens:
          <strong>{{ formatCurrency(preview.itemsDiscount) }}</strong>
        </p>
        <p>
          Desconto geral:
          <strong>{{ formatCurrency(preview.discount) }}</strong>
        </p>
        <p>
          Acréscimo: <strong>{{ formatCurrency(preview.surcharge) }}</strong>
        </p>
        <p>
          Frete: <strong>{{ formatCurrency(preview.freight) }}</strong>
        </p>
        <p>
          Total da compra: <strong>{{ formatCurrency(preview.total) }}</strong>
        </p>
      </div>
    </section>

    <section class="section">
      <h3>Pagamento</h3>
      <div class="payment-toolbar">
        <button type="button" class="secondary" @click="addPaymentLine">
          Adicionar pagamento
        </button>
        <div class="installments">
          <input
            v-model.number="installment.count"
            type="number"
            min="2"
            placeholder="Parcelas"
          />
          <input v-model="installment.first_due_date" type="date" />
          <button type="button" class="secondary" @click="generateInstallments">
            Gerar parcelamento
          </button>
        </div>
      </div>
      <p v-if="installmentWarning" class="installment-warning">
        {{ installmentWarning }}
      </p>

      <div v-if="modelValue.payments.length" class="table-wrapper">
        <table class="table">
          <thead>
            <tr>
              <th>Forma de pagamento</th>
              <th>Valor</th>
              <th>Vencimento</th>
              <th>Data do pagamento</th>
              <th>Parcela</th>
              <th>Observações</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(payment, index) in modelValue.payments" :key="index">
              <td>
                <select
                  :value="payment.payment_method"
                  @change="
                    updatePayment(index, 'payment_method', $event.target.value)
                  "
                >
                  <option value="cash">Dinheiro</option>
                  <option value="pix">PIX</option>
                  <option value="credit_card">Cartão de crédito</option>
                  <option value="debit_card">Cartão de débito</option>
                  <option value="bank_transfer">Transferência bancária</option>
                  <option value="bank_slip">Boleto bancário</option>
                  <option value="other">Outro</option>
                </select>
              </td>
              <td>
                <input
                  type="text"
                  :value="payment.amount"
                  @input="updatePayment(index, 'amount', $event.target.value)"
                />
              </td>
              <td>
                <input
                  type="date"
                  :value="payment.due_date"
                  @input="updatePayment(index, 'due_date', $event.target.value)"
                />
              </td>
              <td>
                <input
                  type="date"
                  :value="dateOnly(payment.paid_at)"
                  @input="updatePayment(index, 'paid_at', $event.target.value)"
                />
              </td>
              <td>
                <input
                  type="number"
                  min="1"
                  :value="payment.installment_number"
                  @input="
                    updatePayment(
                      index,
                      'installment_number',
                      parseInteger($event.target.value)
                    )
                  "
                />
              </td>
              <td>
                <input
                  type="text"
                  :value="payment.notes"
                  @input="updatePayment(index, 'notes', $event.target.value)"
                />
              </td>
              <td>
                <button
                  type="button"
                  class="danger"
                  @click="removePayment(index)"
                >
                  Remover
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else class="empty">Nenhum pagamento informado.</p>
      <small v-if="errors.payments" class="error">{{ errors.payments }}</small>
    </section>

    <div class="actions">
      <button type="button" class="secondary" @click="emit('cancel')">
        Voltar
      </button>
      <button type="submit">{{ submitLabel }}</button>
    </div>
  </form>
</template>

<script setup>
import { computed, reactive, ref } from "vue";
import PurchaseService from "../../service/PurchaseService";
import { debounce } from "../../utils/debounce";
import { formatCurrencyBRL, normalizeDecimalInput } from "../../utils/currency";

const props = defineProps({
  modelValue: { type: Object, required: true },
  errors: { type: Object, default: () => ({}) },
  submitLabel: { type: String, default: "Salvar como rascunho" },
});

const emit = defineEmits(["update:modelValue", "submit", "cancel"]);

const supplierSearch = ref("");
const productSearch = ref("");
const selectedProductId = ref("");
const supplierOptions = ref([]);
const productOptions = ref([]);
const installmentWarning = ref("");

const installment = reactive({
  count: 3,
  first_due_date: "",
});

const fetchSupplierOptions = debounce(async () => {
  const response = await PurchaseService.supplierOptions({
    search: supplierSearch.value || undefined,
    per_page: 20,
  });
  supplierOptions.value = response.data.data || [];
}, 300);

const fetchProductOptions = debounce(async () => {
  const response = await PurchaseService.productOptions({
    search: productSearch.value || undefined,
    per_page: 20,
  });
  productOptions.value = response.data.data || [];
}, 300);

const onSupplierSearch = (event) => {
  supplierSearch.value = event.target.value;
  fetchSupplierOptions();
};

const onProductSearch = (event) => {
  productSearch.value = event.target.value;
  fetchProductOptions();
};

const updateModel = (next) => {
  emit("update:modelValue", next);
};

const updateField = (field, value) => {
  updateModel({ ...props.modelValue, [field]: value });
};

const parseInteger = (value) => {
  if (value === "" || value === null || value === undefined) {
    return null;
  }

  const parsed = Number(value);
  return Number.isFinite(parsed) ? Math.trunc(parsed) : null;
};

const addProduct = () => {
  const productId = parseInteger(selectedProductId.value);
  const selected = productOptions.value.find((item) => item.id === productId);

  if (!selected) {
    return;
  }

  const existingIndex = props.modelValue.items.findIndex(
    (item) => item.product_id === selected.id
  );
  const unit = selected.measurement_unit;
  const allowsDecimal = Boolean(unit?.allows_decimal);

  if (existingIndex >= 0) {
    const nextItems = [...props.modelValue.items];
    const current = nextItems[existingIndex];
    const amount = Number(normalizeDecimalInput(current.quantity, 3) || 0) + 1;
    nextItems[existingIndex] = {
      ...current,
      quantity: allowsDecimal ? amount.toFixed(3) : String(Math.trunc(amount)),
    };

    updateModel({ ...props.modelValue, items: nextItems });
    selectedProductId.value = "";
    return;
  }

  const stockLabel = `${selected.stock || "0.000"} ${
    unit?.abbreviation || ""
  }`.trim();
  const nextItems = [
    ...props.modelValue.items,
    {
      product_id: selected.id,
      product_name: selected.name,
      product_sku: selected.sku,
      measurement_unit: unit?.abbreviation || null,
      allows_decimal: allowsDecimal,
      quantity: allowsDecimal ? "1.000" : "1",
      unit_cost: String(selected.cost_price || "0.00"),
      discount: "0.00",
      stock_label: stockLabel || "Não informado",
    },
  ];

  updateModel({ ...props.modelValue, items: nextItems });
  selectedProductId.value = "";
};

const updateItem = (index, field, value) => {
  const nextItems = [...props.modelValue.items];
  nextItems[index] = { ...nextItems[index], [field]: value };
  updateModel({ ...props.modelValue, items: nextItems });
};

const removeItem = (index) => {
  const nextItems = [...props.modelValue.items];
  nextItems.splice(index, 1);
  updateModel({ ...props.modelValue, items: nextItems });
};

const addPaymentLine = () => {
  const nextPayments = [
    ...props.modelValue.payments,
    {
      payment_method: "cash",
      amount: "0.00",
      due_date: "",
      paid_at: "",
      installment_number: null,
      notes: "",
    },
  ];

  updateModel({ ...props.modelValue, payments: nextPayments });
};

const updatePayment = (index, field, value) => {
  const nextPayments = [...props.modelValue.payments];
  nextPayments[index] = { ...nextPayments[index], [field]: value };
  updateModel({ ...props.modelValue, payments: nextPayments });
};

const removePayment = (index) => {
  const nextPayments = [...props.modelValue.payments];
  nextPayments.splice(index, 1);
  updateModel({ ...props.modelValue, payments: nextPayments });
};

const centsToMoney = (value) => (value / 100).toFixed(2);

const generateInstallments = () => {
  installmentWarning.value = "";

  const count = Number(installment.count || 0);
  const firstDueDate = installment.first_due_date;

  if (!Number.isInteger(count) || count < 2) {
    installmentWarning.value =
      "Informe pelo menos 2 parcelas para gerar o parcelamento.";
    return;
  }

  if (!firstDueDate) {
    installmentWarning.value = "Informe a data do primeiro vencimento.";
    return;
  }

  const total = toNumber(preview.value.total, 2);
  const totalCents = Math.round(total * 100);

  if (totalCents <= 0) {
    installmentWarning.value =
      "O total da compra deve ser maior que zero para gerar parcelas.";
    return;
  }

  const base = Math.floor(totalCents / count);
  let remainder = totalCents - base * count;
  const startDate = new Date(`${firstDueDate}T00:00:00`);

  const nextPayments = [];

  for (let index = 0; index < count; index += 1) {
    const dueDate = new Date(startDate);
    dueDate.setMonth(dueDate.getMonth() + index);

    const amount = base + (index === count - 1 ? remainder : 0);
    remainder = index === count - 1 ? 0 : remainder;

    nextPayments.push({
      payment_method: "bank_slip",
      amount: centsToMoney(amount),
      due_date: dueDate.toISOString().slice(0, 10),
      paid_at: "",
      installment_number: index + 1,
      notes: `Parcela ${index + 1} de ${count}`,
    });
  }

  updateModel({
    ...props.modelValue,
    payments: nextPayments,
  });
};

const toNumber = (value, scale = 2) =>
  Number(normalizeDecimalInput(value, scale) || 0);

const preview = computed(() => {
  let subtotal = 0;
  let itemsDiscount = 0;

  props.modelValue.items.forEach((item) => {
    const quantity = toNumber(item.quantity, 3);
    const unitCost = toNumber(item.unit_cost, 2);
    const itemDiscount = toNumber(item.discount, 2);
    const itemSubtotal = quantity * unitCost;

    subtotal += itemSubtotal;
    itemsDiscount += itemDiscount;
  });

  const discount = toNumber(props.modelValue.discount, 2);
  const surcharge = toNumber(props.modelValue.surcharge, 2);
  const freight = toNumber(props.modelValue.freight, 2);
  const total = Math.max(
    subtotal - itemsDiscount - discount + surcharge + freight,
    0
  );

  return {
    subtotal,
    itemsDiscount,
    discount,
    surcharge,
    freight,
    total,
  };
});

const previewItemSubtotal = (item) => {
  const quantity = toNumber(item.quantity, 3);
  const unitCost = toNumber(item.unit_cost, 2);
  return formatCurrencyBRL(quantity * unitCost);
};

const previewItemTotal = (item) => {
  const quantity = toNumber(item.quantity, 3);
  const unitCost = toNumber(item.unit_cost, 2);
  const discount = toNumber(item.discount, 2);
  return formatCurrencyBRL(Math.max(quantity * unitCost - discount, 0));
};

const formatCurrency = (value) => formatCurrencyBRL(value || 0);

const dateOnly = (value) => {
  if (!value) {
    return "";
  }

  return String(value).slice(0, 10);
};

fetchSupplierOptions();
fetchProductOptions();
</script>

<style scoped>
.purchase-form {
  display: grid;
  gap: 14px;
}

.section {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 16px;
}

.section h3 {
  margin: 0 0 12px;
}

.grid {
  display: grid;
  gap: 10px;
}

.grid.three {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.field {
  display: grid;
  gap: 6px;
}

.field label {
  font-weight: 600;
}

.field input,
.field select,
.field textarea,
.add-product input,
.add-product select {
  width: 100%;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 8px 10px;
}

.add-product {
  display: grid;
  grid-template-columns: 2fr 2fr auto;
  gap: 8px;
  margin-bottom: 10px;
}

.table-wrapper {
  overflow-x: auto;
}

.table {
  width: 100%;
  border-collapse: collapse;
  min-width: 980px;
}

.table th,
.table td {
  text-align: left;
  border-bottom: 1px solid #eef2f7;
  padding: 8px;
}

.summary {
  background: #f8fafc;
  border-radius: 8px;
  padding: 10px;
}

.summary p {
  margin: 4px 0;
}

.payment-toolbar {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 8px;
}

.installments {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
  min-width: 380px;
}

.installment-warning {
  color: #b45309;
  margin-bottom: 8px;
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

button {
  border: none;
  border-radius: 8px;
  background: #1d4ed8;
  color: #fff;
  padding: 9px 12px;
  cursor: pointer;
  font-weight: 600;
}

button.secondary {
  background: #e5e7eb;
  color: #111827;
}

button.danger {
  background: #ef4444;
}

.error {
  color: #b91c1c;
  font-size: 12px;
}

.empty {
  color: #4b5563;
}

@media (max-width: 960px) {
  .grid.three {
    grid-template-columns: 1fr;
  }

  .add-product {
    grid-template-columns: 1fr;
  }

  .actions {
    flex-direction: column-reverse;
  }

  .installments {
    grid-template-columns: 1fr;
    min-width: 100%;
  }

  .actions button {
    width: 100%;
  }
}
</style>
