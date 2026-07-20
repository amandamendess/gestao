<template>
  <form class="supplier-form" @submit.prevent="$emit('submit')">
    <div class="grid">
      <div class="field">
        <label for="type">Tipo de pessoa</label>
        <select
          id="type"
          :value="modelValue.type"
          @change="update('type', $event.target.value)"
        >
          <option value="individual">Pessoa física</option>
          <option value="company">Pessoa jurídica</option>
        </select>
        <small v-if="errors.type" class="error">{{ errors.type }}</small>
      </div>

      <div class="field field-wide">
        <label for="name">{{
          modelValue.type === "company" ? "Razão social" : "Nome completo"
        }}</label>
        <input
          id="name"
          type="text"
          :value="modelValue.name"
          @input="update('name', $event.target.value)"
        />
        <small v-if="errors.name" class="error">{{ errors.name }}</small>
      </div>

      <div class="field" v-if="modelValue.type === 'company'">
        <label for="trade_name">Nome fantasia</label>
        <input
          id="trade_name"
          type="text"
          :value="modelValue.trade_name"
          @input="update('trade_name', $event.target.value)"
        />
        <small v-if="errors.trade_name" class="error">{{
          errors.trade_name
        }}</small>
      </div>

      <div class="field">
        <label for="document">{{
          modelValue.type === "company" ? "CNPJ" : "CPF"
        }}</label>
        <input
          id="document"
          type="text"
          :value="modelValue.document"
          @input="onDocumentInput"
          :placeholder="
            modelValue.type === 'company'
              ? '00.000.000/0000-00'
              : '000.000.000-00'
          "
        />
        <small v-if="errors.document" class="error">{{
          errors.document
        }}</small>
      </div>

      <div class="field" v-if="modelValue.type === 'company'">
        <label for="state_registration">Inscricao estadual</label>
        <input
          id="state_registration"
          type="text"
          :value="modelValue.state_registration"
          @input="update('state_registration', $event.target.value)"
        />
        <small v-if="errors.state_registration" class="error">{{
          errors.state_registration
        }}</small>
      </div>

      <div class="field">
        <label for="email">E-mail</label>
        <input
          id="email"
          type="email"
          :value="modelValue.email"
          @input="update('email', $event.target.value)"
        />
        <small v-if="errors.email" class="error">{{ errors.email }}</small>
      </div>

      <div class="field">
        <label for="phone">Telefone</label>
        <input
          id="phone"
          type="text"
          :value="modelValue.phone"
          @input="onPhoneInput('phone', $event.target.value)"
        />
        <small v-if="errors.phone" class="error">{{ errors.phone }}</small>
      </div>

      <div class="field">
        <label for="mobile">Celular</label>
        <input
          id="mobile"
          type="text"
          :value="modelValue.mobile"
          @input="onPhoneInput('mobile', $event.target.value)"
        />
        <small v-if="errors.mobile" class="error">{{ errors.mobile }}</small>
      </div>

      <div class="field field-wide">
        <label for="contact_name">Nome do contato</label>
        <input
          id="contact_name"
          type="text"
          :value="modelValue.contact_name"
          @input="update('contact_name', $event.target.value)"
        />
        <small v-if="errors.contact_name" class="error">{{
          errors.contact_name
        }}</small>
      </div>

      <div class="field">
        <label for="contact_email">E-mail do contato</label>
        <input
          id="contact_email"
          type="email"
          :value="modelValue.contact_email"
          @input="update('contact_email', $event.target.value)"
        />
        <small v-if="errors.contact_email" class="error">{{
          errors.contact_email
        }}</small>
      </div>

      <div class="field">
        <label for="contact_phone">Telefone do contato</label>
        <input
          id="contact_phone"
          type="text"
          :value="modelValue.contact_phone"
          @input="onPhoneInput('contact_phone', $event.target.value)"
        />
        <small v-if="errors.contact_phone" class="error">{{
          errors.contact_phone
        }}</small>
      </div>

      <div class="field">
        <label for="zip_code">CEP</label>
        <input
          id="zip_code"
          type="text"
          :value="modelValue.zip_code"
          @input="onZipInput"
          placeholder="00000-000"
        />
        <small v-if="errors.zip_code" class="error">{{
          errors.zip_code
        }}</small>
      </div>

      <div class="field field-wide">
        <label for="street">Logradouro</label>
        <input
          id="street"
          type="text"
          :value="modelValue.street"
          @input="update('street', $event.target.value)"
        />
        <small v-if="errors.street" class="error">{{ errors.street }}</small>
      </div>

      <div class="field">
        <label for="number">Numero</label>
        <input
          id="number"
          type="text"
          :value="modelValue.number"
          @input="update('number', $event.target.value)"
        />
        <small v-if="errors.number" class="error">{{ errors.number }}</small>
      </div>

      <div class="field">
        <label for="complement">Complemento</label>
        <input
          id="complement"
          type="text"
          :value="modelValue.complement"
          @input="update('complement', $event.target.value)"
        />
        <small v-if="errors.complement" class="error">{{
          errors.complement
        }}</small>
      </div>

      <div class="field">
        <label for="neighborhood">Bairro</label>
        <input
          id="neighborhood"
          type="text"
          :value="modelValue.neighborhood"
          @input="update('neighborhood', $event.target.value)"
        />
        <small v-if="errors.neighborhood" class="error">{{
          errors.neighborhood
        }}</small>
      </div>

      <div class="field">
        <label for="city">Cidade</label>
        <input
          id="city"
          type="text"
          :value="modelValue.city"
          @input="update('city', $event.target.value)"
        />
        <small v-if="errors.city" class="error">{{ errors.city }}</small>
      </div>

      <div class="field">
        <label for="state">UF</label>
        <select
          id="state"
          :value="modelValue.state"
          @change="update('state', $event.target.value)"
        >
          <option value="">Selecione</option>
          <option v-for="uf in states" :key="uf" :value="uf">{{ uf }}</option>
        </select>
        <small v-if="errors.state" class="error">{{ errors.state }}</small>
      </div>

      <div class="field field-wide">
        <label for="payment_terms">Condição de pagamento</label>
        <input
          id="payment_terms"
          type="text"
          :value="modelValue.payment_terms"
          @input="update('payment_terms', $event.target.value)"
          placeholder="Ex.: 30 dias"
        />
        <small v-if="errors.payment_terms" class="error">{{
          errors.payment_terms
        }}</small>
      </div>

      <div class="field field-wide">
        <label for="notes">Observações</label>
        <textarea
          id="notes"
          rows="4"
          :value="modelValue.notes"
          @input="update('notes', $event.target.value)"
        ></textarea>
        <small v-if="errors.notes" class="error">{{ errors.notes }}</small>
      </div>

      <div class="field" v-if="showStatus">
        <label for="status">Status</label>
        <select
          id="status"
          :value="String(modelValue.status)"
          @change="onStatusChange"
        >
          <option value="true">Ativo</option>
          <option value="false">Inativo</option>
        </select>
        <small v-if="errors.status" class="error">{{ errors.status }}</small>
      </div>
    </div>

    <div class="actions">
      <button
        type="button"
        class="secondary"
        :disabled="loading"
        @click="$emit('cancel')"
      >
        Cancelar
      </button>
      <button type="submit" :disabled="loading">
        {{ loading ? "Salvando..." : submitLabel }}
      </button>
    </div>
  </form>
</template>

<script setup>
import { BRAZIL_STATES } from "../../utils/states";
import {
  formatDocumentByType,
  formatPhone,
  formatZipCode,
} from "../../utils/brFormatters";

const props = defineProps({
  modelValue: {
    type: Object,
    required: true,
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
  loading: {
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

const states = BRAZIL_STATES;

const emit = defineEmits(["update:modelValue", "submit", "cancel"]);

const update = (field, value) => {
  emit("update:modelValue", {
    ...props.modelValue,
    [field]: value,
  });
};

const onDocumentInput = (event) => {
  update(
    "document",
    formatDocumentByType(event.target.value, props.modelValue.type)
  );
};

const onPhoneInput = (field, value) => {
  update(field, formatPhone(value));
};

const onZipInput = (event) => {
  update("zip_code", formatZipCode(event.target.value));
};

const onStatusChange = (event) => {
  update("status", event.target.value === "true");
};
</script>

<style scoped>
.supplier-form {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 16px;
}

.grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.field {
  display: grid;
  gap: 6px;
}

.field-wide {
  grid-column: 1 / -1;
}

label {
  font-size: 13px;
  color: #374151;
  font-weight: 600;
}

input,
select,
textarea {
  width: 100%;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 9px 10px;
  font-size: 14px;
}

input:focus,
select:focus,
textarea:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.actions {
  margin-top: 14px;
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

button {
  border: none;
  border-radius: 8px;
  padding: 10px 14px;
  font-weight: 600;
  cursor: pointer;
  background: #1d4ed8;
  color: #fff;
}

button.secondary {
  background: #e5e7eb;
  color: #111827;
}

.error {
  color: #b91c1c;
}

@media (max-width: 900px) {
  .grid {
    grid-template-columns: 1fr;
  }
}
</style>
