<template>
  <form class="product-form" @submit.prevent="$emit('submit')">
    <section class="section">
      <h3>Informações principais</h3>
      <div class="grid">
        <div class="field field-wide">
          <label for="name">Nome</label>
          <input
            id="name"
            type="text"
            :value="modelValue.name"
            @input="update('name', $event.target.value)"
          />
          <small v-if="errors.name" class="error">{{ errors.name }}</small>
        </div>

        <div class="field">
          <label for="sku">SKU</label>
          <input
            id="sku"
            type="text"
            :value="modelValue.sku"
            @input="onSkuInput"
            placeholder="PROD-0001"
          />
          <small v-if="errors.sku" class="error">{{ errors.sku }}</small>
        </div>

        <div class="field">
          <label for="barcode">Código de barras</label>
          <input
            id="barcode"
            type="text"
            :value="modelValue.barcode"
            @input="onBarcodeInput"
            placeholder="Somente números"
          />
          <small v-if="errors.barcode" class="error">{{
            errors.barcode
          }}</small>
        </div>

        <div class="field field-wide">
          <label for="description">Descrição</label>
          <textarea
            id="description"
            rows="3"
            :value="modelValue.description"
            @input="update('description', $event.target.value)"
          ></textarea>
          <small v-if="errors.description" class="error">{{
            errors.description
          }}</small>
        </div>
      </div>
    </section>

    <section class="section">
      <h3>Classificação</h3>
      <div class="grid">
        <div class="field">
          <label for="product_category_id">Categoria</label>
          <select
            id="product_category_id"
            :value="modelValue.product_category_id"
            @change="
              update('product_category_id', parseId($event.target.value))
            "
            :disabled="loadingOptions"
          >
            <option :value="null">Selecione uma categoria</option>
            <option
              v-for="category in categories"
              :key="category.id"
              :value="category.id"
            >
              {{ category.name
              }}{{ category.status ? "" : " (Categoria inativa)" }}
            </option>
          </select>
          <small v-if="errors.product_category_id" class="error">{{
            errors.product_category_id
          }}</small>
          <small v-else-if="!loadingOptions && !categories.length" class="hint">
            Nenhuma categoria ativa disponível. Cadastre ou ative uma categoria
            antes de continuar.
          </small>
        </div>

        <div class="field">
          <label for="measurement_unit_id">Unidade de medida</label>
          <select
            id="measurement_unit_id"
            :value="modelValue.measurement_unit_id"
            @change="
              update('measurement_unit_id', parseId($event.target.value))
            "
            :disabled="loadingOptions"
          >
            <option :value="null">Selecione uma unidade de medida</option>
            <option
              v-for="unit in measurementUnits"
              :key="unit.id"
              :value="unit.id"
            >
              {{ unit.name }} ({{ unit.abbreviation }}){{
                unit.status ? "" : " (Unidade inativa)"
              }}
            </option>
          </select>
          <small v-if="errors.measurement_unit_id" class="error">{{
            errors.measurement_unit_id
          }}</small>
          <small
            v-else-if="!loadingOptions && !measurementUnits.length"
            class="hint"
          >
            Nenhuma unidade de medida ativa disponível. Cadastre ou ative uma
            unidade antes de continuar.
          </small>
        </div>
      </div>
    </section>

    <section class="section">
      <h3>Preços</h3>
      <div class="grid">
        <div class="field">
          <label for="cost_price">Preço de custo</label>
          <input
            id="cost_price"
            type="text"
            :value="modelValue.cost_price"
            @input="update('cost_price', $event.target.value)"
            placeholder="R$ 0,00"
          />
          <small v-if="errors.cost_price" class="error">{{
            errors.cost_price
          }}</small>
          <small class="hint">{{ costPricePreview }}</small>
        </div>

        <div class="field">
          <label for="sale_price">Preço de venda</label>
          <input
            id="sale_price"
            type="text"
            :value="modelValue.sale_price"
            @input="update('sale_price', $event.target.value)"
            placeholder="R$ 0,00"
          />
          <small v-if="errors.sale_price" class="error">{{
            errors.sale_price
          }}</small>
          <small class="hint">{{ salePricePreview }}</small>
          <small v-if="isSaleBelowCost" class="warning"
            >O preço de venda está abaixo do preço de custo.</small
          >
        </div>
      </div>
    </section>

    <section class="section">
      <h3>Controle de estoque</h3>
      <div class="grid">
        <div class="field">
          <label for="minimum_stock">Estoque mínimo</label>
          <input
            id="minimum_stock"
            :step="allowsDecimal ? '0.001' : '1'"
            type="number"
            min="0"
            :value="modelValue.minimum_stock"
            @input="update('minimum_stock', $event.target.value)"
          />
          <small v-if="errors.minimum_stock" class="error">{{
            errors.minimum_stock
          }}</small>
          <small class="hint">
            {{
              allowsDecimal
                ? "Esta unidade permite quantidades fracionadas."
                : "Esta unidade aceita apenas quantidades inteiras."
            }}
          </small>
        </div>

        <div class="field" v-if="showStatus">
          <label for="status">Status</label>
          <select
            id="status"
            :value="String(modelValue.status)"
            @change="update('status', $event.target.value === 'true')"
          >
            <option value="true">Ativo</option>
            <option value="false">Inativo</option>
          </select>
          <small v-if="errors.status" class="error">{{ errors.status }}</small>
        </div>
      </div>
    </section>

    <section class="section">
      <h3>Observações</h3>
      <div class="grid">
        <div class="field field-wide">
          <label for="notes">Observações</label>
          <textarea
            id="notes"
            rows="3"
            :value="modelValue.notes"
            @input="update('notes', $event.target.value)"
          ></textarea>
          <small v-if="errors.notes" class="error">{{ errors.notes }}</small>
        </div>
      </div>
    </section>

    <div class="actions">
      <button
        type="button"
        class="secondary"
        :disabled="loading"
        @click="$emit('cancel')"
      >
        Cancelar
      </button>
      <button
        type="submit"
        :disabled="loading || !categories.length || !measurementUnits.length"
      >
        {{ loading ? "Salvando..." : submitLabel }}
      </button>
    </div>
  </form>
</template>

<script setup>
import { computed } from "vue";
import { formatCurrencyBRL, normalizeDecimalInput } from "../../utils/currency";

const props = defineProps({
  modelValue: {
    type: Object,
    required: true,
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
  categories: {
    type: Array,
    default: () => [],
  },
  measurementUnits: {
    type: Array,
    default: () => [],
  },
  loading: {
    type: Boolean,
    default: false,
  },
  loadingOptions: {
    type: Boolean,
    default: false,
  },
  submitLabel: {
    type: String,
    default: "Salvar",
  },
  showStatus: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(["update:modelValue", "submit", "cancel"]);

const update = (field, value) => {
  emit("update:modelValue", {
    ...props.modelValue,
    [field]: value,
  });
};

const onSkuInput = (event) => {
  const upper = String(event.target.value || "").toUpperCase();
  update("sku", upper);
};

const onBarcodeInput = (event) => {
  const digits = String(event.target.value || "").replace(/\D+/g, "");
  update("barcode", digits);
};

const parseId = (value) => {
  if (value === "" || value === null || value === undefined) {
    return null;
  }

  const parsed = Number(value);
  return Number.isFinite(parsed) ? parsed : null;
};

const selectedUnit = computed(() => {
  const unitId = Number(props.modelValue.measurement_unit_id || 0);
  return props.measurementUnits.find((unit) => unit.id === unitId) || null;
});

const allowsDecimal = computed(
  () => selectedUnit.value?.allows_decimal ?? false
);

const costPricePreview = computed(() => {
  const numeric = normalizeDecimalInput(props.modelValue.cost_price, 2);
  return formatCurrencyBRL(numeric || 0);
});

const salePricePreview = computed(() => {
  const numeric = normalizeDecimalInput(props.modelValue.sale_price, 2);
  return formatCurrencyBRL(numeric || 0);
});

const isSaleBelowCost = computed(() => {
  const cost = normalizeDecimalInput(props.modelValue.cost_price, 2) || 0;
  const sale = normalizeDecimalInput(props.modelValue.sale_price, 2) || 0;
  return sale < cost;
});
</script>

<style scoped>
.product-form {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 16px;
}

.section {
  margin-bottom: 20px;
}

.section h3 {
  margin: 0 0 10px;
  font-size: 18px;
}

.grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.field-wide {
  grid-column: span 2;
}

label {
  font-size: 14px;
  font-weight: 600;
  color: #374151;
}

input,
select,
textarea {
  width: 100%;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 10px;
  font-size: 14px;
}

input:focus,
select:focus,
textarea:focus {
  border-color: #2563eb;
  outline: 2px solid rgba(37, 99, 235, 0.15);
}

.error {
  color: #b91c1c;
  font-size: 12px;
}

.hint {
  color: #6b7280;
  font-size: 12px;
}

.warning {
  color: #b45309;
  font-size: 12px;
}

.actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  margin-top: 8px;
}

button {
  border: none;
  border-radius: 8px;
  padding: 10px 14px;
  font-weight: 600;
  cursor: pointer;
}

button.secondary {
  background: #e5e7eb;
  color: #111827;
}

button[type="submit"] {
  background: #1d4ed8;
  color: #fff;
}

button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

@media (max-width: 900px) {
  .grid {
    grid-template-columns: 1fr;
  }

  .field-wide {
    grid-column: span 1;
  }

  .actions {
    flex-direction: column;
  }

  .actions button {
    width: 100%;
  }
}
</style>
