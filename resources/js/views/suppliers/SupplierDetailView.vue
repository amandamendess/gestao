<template>
  <section class="suppliers-detail-page">
    <header class="page-header">
      <div>
        <h2>Detalhes do fornecedor</h2>
        <p>Visualize os dados completos do fornecedor.</p>
      </div>
      <div class="header-actions">
        <button type="button" class="secondary" @click="goBack">Voltar</button>
        <button type="button" class="primary" @click="goEdit">Editar</button>
      </div>
    </header>

    <p v-if="loading" class="loading">Carregando fornecedor...</p>

    <article v-else-if="supplier" class="card">
      <h3>{{ supplier.name }}</h3>
      <p class="subline">
        {{ supplier.type_label }} •
        {{ supplier.formatted_document || "Nao informado" }}
      </p>

      <div class="grid">
        <div>
          <strong>Status</strong>
          <p>{{ supplier.status_label || "Nao informado" }}</p>
        </div>
        <div>
          <strong>E-mail</strong>
          <p>{{ supplier.email || "Nao informado" }}</p>
        </div>
        <div>
          <strong>Telefone</strong>
          <p>{{ supplier.phone || "Nao informado" }}</p>
        </div>
        <div>
          <strong>Celular</strong>
          <p>{{ supplier.mobile || "Nao informado" }}</p>
        </div>
        <div>
          <strong>Nome fantasia</strong>
          <p>{{ supplier.trade_name || "Nao informado" }}</p>
        </div>
        <div>
          <strong>Inscricao estadual</strong>
          <p>{{ supplier.state_registration || "Nao informado" }}</p>
        </div>
      </div>

      <h4>Contato comercial</h4>
      <p>
        <strong>Nome:</strong> {{ supplier.contact?.name || "Nao informado" }}
      </p>
      <p>
        <strong>E-mail:</strong>
        {{ supplier.contact?.email || "Nao informado" }}
      </p>
      <p>
        <strong>Telefone:</strong>
        {{ supplier.contact?.phone || "Nao informado" }}
      </p>

      <h4>Endereco</h4>
      <p>
        {{ supplier.address?.street || "Nao informado" }},
        {{ supplier.address?.number || "S/N" }}
        {{
          supplier.address?.complement
            ? ` - ${supplier.address.complement}`
            : ""
        }}
      </p>
      <p>
        {{ supplier.address?.neighborhood || "Nao informado" }} -
        {{ supplier.address?.city || "Nao informado" }}/{{
          supplier.address?.state || "--"
        }}
      </p>
      <p>CEP: {{ supplier.address?.zip_code || "Nao informado" }}</p>

      <h4>Condição de pagamento</h4>
      <p>{{ supplier.payment_terms || "Nao informado" }}</p>

      <h4>Observações</h4>
      <p>{{ supplier.notes || "Nao informado" }}</p>

      <div class="dates">
        <small>Criado em: {{ formatDate(supplier.created_at) }}</small>
        <small>Atualizado em: {{ formatDate(supplier.updated_at) }}</small>
      </div>
    </article>
  </section>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import SupplierService from "../../service/SupplierService";

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const supplier = ref(null);

const formatDate = (value) => {
  if (!value) {
    return "Nao informado";
  }

  return new Intl.DateTimeFormat("pt-BR", {
    dateStyle: "short",
    timeStyle: "short",
  }).format(new Date(value));
};

const loadSupplier = async () => {
  loading.value = true;

  try {
    const response = await SupplierService.get(route.params.id);
    supplier.value = response.data.result;
  } catch (requestError) {
    await Swal.fire("Erro", "Fornecedor nao encontrado.", "error");
    router.replace({ name: "suppliers.index" });
  } finally {
    loading.value = false;
  }
};

const goBack = () => router.push({ name: "suppliers.index" });
const goEdit = () =>
  router.push({ name: "suppliers.edit", params: { id: route.params.id } });

onMounted(loadSupplier);
</script>

<style scoped>
.suppliers-detail-page {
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
}
</style>
