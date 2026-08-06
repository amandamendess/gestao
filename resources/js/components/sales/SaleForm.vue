<template>
  <form class="sale-form" @submit.prevent="emit('submit')">
    <section class="section">
      <h3>Informações da venda</h3>
      <div class="grid two">
        <div class="field">
          <label for="sale_date">Data da venda</label>
          <input
            id="sale_date"
            type="date"
            :value="modelValue.sale_date"
            @input="updateField('sale_date', $event.target.value)"
          />
          <small v-if="errors.sale_date" class="error">{{
            errors.sale_date
          }}</small>
        </div>

        <div class="field">
          <label for="customer_search">Cliente</label>
          <input
            id="customer_search"
            type="text"
            placeholder="Pesquisar por nome, CPF, CNPJ ou e-mail"
            :value="customerSearch"
            @input="onCustomerSearch"
          />
          <select
            :value="modelValue.customer_id || ''"
            @change="
              updateField('customer_id', parseInteger($event.target.value))
            "
          >
            <option value="">Selecione um cliente</option>
            <option
              v-for="customer in customerOptions"
              :key="customer.id"
              :value="customer.id"
            >
              {{ customer.label }}
            </option>
          </select>
          <small v-if="errors.customer_id" class="error">{{
            errors.customer_id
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
              <th>Saldo disponível</th>
              <th>Quantidade</th>
              <th>Preço unitário</th>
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
              <td>{{ item.stock_label }}</td>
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
                  :value="item.unit_price"
                  @input="updateItem(index, 'unit_price', $event.target.value)"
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
      <div class="grid two">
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
          Total da venda: <strong>{{ formatCurrency(preview.total) }}</strong>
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
import SaleService from "../../service/SaleService";
import { debounce } from "../../utils/debounce";
import { formatCurrencyBRL, normalizeDecimalInput } from "../../utils/currency";

const props = defineProps({
  modelValue: { type: Object, required: true },
  errors: { type: Object, default: () => ({}) },
  submitLabel: { type: String, default: "Salvar como rascunho" },
});

const emit = defineEmits(["update:modelValue", "submit", "cancel"]);

const customerSearch = ref("");
const productSearch = ref("");
const selectedProductId = ref("");
const customerOptions = ref([]);
const productOptions = ref([]);

const installment = reactive({
  count: 3,
  first_due_date: "",
});

const installmentWarning = ref("");

const fetchCustomerOptions = debounce(async () => {
  const response = await SaleService.customerOptions({
    search: customerSearch.value || undefined,
    per_page: 20,
  });
  customerOptions.value = response.data.data || [];
}, 300);

const fetchProductOptions = debounce(async () => {
  const response = await SaleService.productOptions({
    search: productSearch.value || undefined,
    per_page: 20,
  });
  productOptions.value = response.data.data || [];
}, 300);

const onCustomerSearch = (event) => {
  customerSearch.value = event.target.value;
  fetchCustomerOptions();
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

const formatQuantity = (value, allowsDecimal) => {
  const number = Number(value || 0);
  return new Intl.NumberFormat("pt-BR", {
    minimumFractionDigits: allowsDecimal ? 3 : 0,
    maximumFractionDigits: allowsDecimal ? 3 : 0,
  }).format(number);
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

  const nextItem = {
    product_id: selected.id,
    product_name: selected.name,
    product_sku: selected.sku,
    measurement_unit: unit?.abbreviation || "Não informado",
    allows_decimal: allowsDecimal,
    stock: selected.stock || "0.000",
    stock_label: `${formatQuantity(selected.stock, allowsDecimal)} ${
      unit?.abbreviation || ""
    }`.trim(),
    quantity: allowsDecimal ? "1.000" : "1",
    unit_price: selected.sale_price || "0.00",
    discount: "0.00",
  };

  updateModel({
    ...props.modelValue,
    items: [...props.modelValue.items, nextItem],
  });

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
  updateModel({
    ...props.modelValue,
    payments: [
      ...props.modelValue.payments,
      {
        payment_method: "cash",
        amount: "0.00",
        due_date: "",
        paid_at: "",
        installment_number: null,
        notes: "",
      },
    ],
  });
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

const dateOnly = (value) => {
  if (!value) {
    return "";
  }
  return String(value).slice(0, 10);
};

const previewItemTotals = (item) => {
  const quantity = Number(normalizeDecimalInput(item.quantity, 3) || 0);
  const unitPrice = Number(normalizeDecimalInput(item.unit_price, 2) || 0);
  const discount = Number(normalizeDecimalInput(item.discount, 2) || 0);
  const subtotal = quantity * unitPrice;
  const total = Math.max(subtotal - discount, 0);

  return { subtotal, total };
};

const previewItemSubtotal = (item) =>
  formatCurrencyBRL(previewItemTotals(item).subtotal);
const previewItemTotal = (item) =>
  formatCurrencyBRL(previewItemTotals(item).total);

const preview = computed(() => {
  const subtotal = props.modelValue.items.reduce(
    (sum, item) => sum + previewItemTotals(item).subtotal,
    0
  );
  const itemsDiscount = props.modelValue.items.reduce(
    (sum, item) => sum + Number(normalizeDecimalInput(item.discount, 2) || 0),
    0
  );
  const discount = Number(
    normalizeDecimalInput(props.modelValue.discount, 2) || 0
  );
  const surcharge = Number(
    normalizeDecimalInput(props.modelValue.surcharge, 2) || 0
  );
  const total = Math.max(subtotal - itemsDiscount - discount + surcharge, 0);

  return { subtotal, itemsDiscount, discount, surcharge, total };
});

const formatCurrency = (value) => formatCurrencyBRL(value);

const generateInstallments = () => {
  const total = Number(preview.value.total || 0);
  const count = Number(installment.count || 0);
  const firstDueDate = installment.first_due_date;

  if (!total || count < 2 || !firstDueDate) {
    installmentWarning.value =
      "Informe o total da venda, a quantidade de parcelas (mínimo 2) e o primeiro vencimento para gerar o parcelamento.";
    return;
  }

  installmentWarning.value = "";

  const totalCents = Math.round(total * 100);
  const base = Math.floor(totalCents / count);
  const remainder = totalCents - base * count;
  const startDate = new Date(`${firstDueDate}T00:00:00`);

  const payments = [];
  for (let i = 1; i <= count; i += 1) {
    const cents = i === count ? base + remainder : base;
    const dueDate = new Date(startDate);
    dueDate.setMonth(startDate.getMonth() + (i - 1));

    payments.push({
      payment_method: "bank_slip",
      amount: (cents / 100).toFixed(2),
      due_date: dueDate.toISOString().slice(0, 10),
      paid_at: "",
      installment_number: i,
      notes: `Parcela ${i} de ${count}`,
    });
  }

  updateModel({ ...props.modelValue, payments });
};

fetchCustomerOptions();
fetchProductOptions();
</script>

<style scoped>
.sale-form {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #e5e7eb;
  padding: 16px;
}

.section {
  margin-bottom: 20px;
}

.section h3 {
  margin: 0 0 10px;
}

.grid {
  display: grid;
  gap: 12px;
}

.grid.two {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin-bottom: 10px;
}

input,
select,
textarea {
  width: 100%;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 9px 10px;
}

.table-wrapper {
  overflow-x: auto;
}

.table {
  width: 100%;
  min-width: 1100px;
  border-collapse: collapse;
}

.table th,
.table td {
  border-bottom: 1px solid #f1f5f9;
  padding: 8px;
  text-align: left;
}

.add-product {
  display: grid;
  grid-template-columns: 2fr 2fr auto;
  gap: 8px;
  margin-bottom: 10px;
}

.payment-toolbar {
  display: flex;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 10px;
}

.installments {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
  width: 100%;
  max-width: 560px;
}

.summary p {
  margin: 4px 0;
}

.installment-warning {
  margin: -4px 0 10px;
  color: #b45309;
  font-size: 13px;
}

.error {
  color: #b91c1c;
  font-size: 12px;
}

.empty {
  color: #6b7280;
  margin: 0;
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

button {
  border: none;
  border-radius: 8px;
  padding: 10px 12px;
  font-weight: 600;
  cursor: pointer;
  background: #1d4ed8;
  color: white;
}

button.secondary {
  background: #e5e7eb;
  color: #111827;
}

button.danger {
  background: #ef4444;
  color: #fff;
}

@media (max-width: 900px) {
  .grid.two,
  .add-product,
  .installments {
    grid-template-columns: 1fr;
  }

  .payment-toolbar {
    flex-direction: column;
  }
}
</style>
