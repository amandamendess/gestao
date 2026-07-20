<template>
  <section class="customers-detail-page">
    <header class="page-header">
      <div>
        <h2>Detalhes do cliente</h2>
        <p>Visualize os dados completos do cliente.</p>
      </div>
      <div class="header-actions">
        <button type="button" class="secondary" @click="goBack">Voltar</button>
        <button type="button" class="primary" @click="goEdit">Editar</button>
      </div>
    </header>

    <p v-if="loading" class="loading">Carregando cliente...</p>

    <article v-else-if="customer" class="card">
      <h3>{{ customer.name }}</h3>
      <p class="subline">
        {{ customer.type_label }} • {{ customer.formatted_document }}
      </p>

      <div class="grid">
        <div>
          <strong>Status</strong>
          <p>{{ customer.status_label }}</p>
        </div>
        <div>
          <strong>E-mail</strong>
          <p>{{ customer.email || "Nao informado" }}</p>
        </div>
        <div>
          <strong>Telefone</strong>
          <p>{{ customer.phone || "Nao informado" }}</p>
        </div>
        <div>
          <strong>Celular</strong>
          <p>{{ customer.mobile || "Nao informado" }}</p>
        </div>
        <div>
          <strong>Nome fantasia</strong>
          <p>{{ customer.trade_name || "Nao informado" }}</p>
        </div>
        <div>
          <strong>Inscricao estadual</strong>
          <p>{{ customer.state_registration || "Nao informado" }}</p>
        </div>
      </div>

      <h4>Endereco</h4>
      <p>
        {{ customer.address.street || "Nao informado" }},
        {{ customer.address.number || "S/N" }}
        {{
          customer.address.complement ? ` - ${customer.address.complement}` : ""
        }}
      </p>
      <p>
        {{ customer.address.neighborhood || "Nao informado" }} -
        {{ customer.address.city || "Nao informado" }}/{{
          customer.address.state || "--"
        }}
      </p>
      <p>CEP: {{ customer.address.zip_code || "Nao informado" }}</p>

      <h4>Observações</h4>
      <p>{{ customer.notes || "Não informado" }}</p>

      <div class="dates">
        <small>Criado em: {{ formatDate(customer.created_at) }}</small>
        <small>Atualizado em: {{ formatDate(customer.updated_at) }}</small>
      </div>
    </article>
  </section>
</template>

<script setup>
import { onMounted, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import Swal from "sweetalert2";
import CustomerService from "../../service/CustomerService";

const route = useRoute();
const router = useRouter();

const loading = ref(true);
const customer = ref(null);

const formatDate = (value) => {
  if (!value) {
    return "Nao informado";
  }

  return new Intl.DateTimeFormat("pt-BR", {
    dateStyle: "short",
    timeStyle: "short",
  }).format(new Date(value));
};

const loadCustomer = async () => {
  loading.value = true;

  try {
    const response = await CustomerService.get(route.params.id);
    customer.value = response.data.result;
  } catch (requestError) {
    await Swal.fire("Erro", "Cliente nao encontrado.", "error");
    router.replace({ name: "customers.index" });
  } finally {
    loading.value = false;
  }
};

const goBack = () => router.push({ name: "customers.index" });
const goEdit = () =>
  router.push({ name: "customers.edit", params: { id: route.params.id } });

onMounted(loadCustomer);
</script>

<style scoped>
.customers-detail-page {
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
