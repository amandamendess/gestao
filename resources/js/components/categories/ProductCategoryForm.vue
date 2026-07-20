<template>
  <form class="category-form" @submit.prevent="$emit('submit')">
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

      <div class="field field-wide" v-if="modelValue.slug">
        <label for="slug">Slug</label>
        <input id="slug" type="text" :value="modelValue.slug" disabled />
      </div>

      <div class="field field-wide">
        <label for="description">Descricao</label>
        <textarea
          id="description"
          rows="4"
          :value="modelValue.description"
          @input="update('description', $event.target.value)"
        ></textarea>
        <small v-if="errors.description" class="error">{{
          errors.description
        }}</small>
      </div>

      <div class="field" v-if="showStatus">
        <label for="status">Status</label>
        <select
          id="status"
          :value="String(modelValue.status)"
          @change="onStatusChange"
        >
          <option value="true">Ativa</option>
          <option value="false">Inativa</option>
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

const emit = defineEmits(["update:modelValue", "submit", "cancel"]);

const update = (field, value) => {
  emit("update:modelValue", {
    ...props.modelValue,
    [field]: value,
  });
};

const onStatusChange = (event) => {
  update("status", event.target.value === "true");
};
</script>

<style scoped>
.category-form {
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
