<template>
  <div class="dashboard">
    <div class="page-header">
      <h2>Dashboard</h2>
      <p class="subtitle">Visão geral do sistema de gestão empresarial</p>
    </div>

    <div v-if="error" class="error-state">
      <p>{{ error }}</p>
      <button type="button" class="retry-button" @click="loadDashboard">
        Tentar novamente
      </button>
    </div>

    <div class="stats-grid">
      <StatCard
        v-for="card in metricCards"
        :key="card.key"
        :title="card.title"
        :value="metricValue(card.key, card.format)"
        :icon="card.icon"
        :color="card.color"
        trend=""
      />
    </div>

    <div class="dashboard-content">
      <div class="card-section">
        <div class="card-header">
          <h3>Atividades Recentes</h3>
        </div>
        <div class="card-body">
          <div v-if="activities.length" class="activity-list">
            <div
              class="activity-item"
              v-for="(activity, index) in activities"
              :key="index"
            >
              <div class="activity-icon">{{ activity.icon }}</div>
              <div class="activity-content">
                <p class="activity-title">{{ activity.title }}</p>
                <p class="activity-time">{{ activity.time }}</p>
              </div>
            </div>
          </div>
          <p v-else class="empty-message">
            Nenhuma atividade recente disponível.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from "vue";
import StatCard from "../components/common/StatCard.vue";
import DashboardService from "../service/DashboardService";

const summary = ref({});
const activities = ref([]);
const loading = ref(true);
const error = ref("");

const metricCards = [
  {
    key: "customers",
    title: "Clientes",
    icon: "👥",
    color: "blue",
    format: "int",
  },
  {
    key: "suppliers",
    title: "Fornecedores",
    icon: "🏢",
    color: "green",
    format: "int",
  },
  {
    key: "products",
    title: "Produtos",
    icon: "📦",
    color: "purple",
    format: "int",
  },
  {
    key: "products_active",
    title: "Produtos ativos",
    icon: "✅",
    color: "green",
    format: "int",
  },
  {
    key: "products_inactive",
    title: "Produtos inativos",
    icon: "⏸️",
    color: "orange",
    format: "int",
  },
  {
    key: "users",
    title: "Usuários",
    icon: "👤",
    color: "orange",
    format: "int",
  },
  {
    key: "sales",
    title: "Quantidade de vendas no mês",
    icon: "🛒",
    color: "blue",
    format: "int",
  },
  {
    key: "sales_total",
    title: "Valor vendido no mês",
    icon: "💰",
    color: "green",
    format: "currency",
  },
  {
    key: "sales_avg_ticket",
    title: "Ticket médio",
    icon: "🎯",
    color: "blue",
    format: "currency",
  },
  {
    key: "sales_pending",
    title: "Vendas pendentes de pagamento",
    icon: "⏳",
    color: "orange",
    format: "int",
  },
  {
    key: "low_stock",
    title: "Estoque baixo",
    icon: "⚠️",
    color: "red",
    format: "int",
  },
  {
    key: "out_of_stock",
    title: "Produtos sem estoque",
    icon: "📉",
    color: "red",
    format: "int",
  },
  {
    key: "accounts_receivable",
    title: "Contas a receber",
    icon: "💵",
    color: "orange",
    format: "currency",
  },
  {
    key: "accounts_payable",
    title: "Contas a pagar",
    icon: "💳",
    color: "purple",
    format: "currency",
  },
  {
    key: "purchases",
    title: "Compras do mês",
    icon: "🛍️",
    color: "blue",
    format: "int",
  },
  {
    key: "purchases_total",
    title: "Valor comprado no mês",
    icon: "📥",
    color: "green",
    format: "currency",
  },
  {
    key: "purchases_waiting_receipt",
    title: "Compras aguardando recebimento",
    icon: "📦",
    color: "orange",
    format: "int",
  },
  {
    key: "purchases_pending_payment",
    title: "Compras com pagamento pendente",
    icon: "⏳",
    color: "orange",
    format: "int",
  },
];

const formatInt = (value) => new Intl.NumberFormat("pt-BR").format(value);

const formatCurrency = (value) =>
  new Intl.NumberFormat("pt-BR", {
    style: "currency",
    currency: "BRL",
  }).format(value);

const metricValue = (key, format) => {
  if (loading.value) {
    return "...";
  }

  const metric = summary.value[key];

  if (!metric?.available) {
    return "Não disponível";
  }

  const value = Number(metric.value ?? 0);

  if (format === "currency") {
    return formatCurrency(value);
  }

  return formatInt(value);
};

const loadDashboard = async () => {
  loading.value = true;
  error.value = "";

  try {
    const response = await DashboardService.getSummary();
    summary.value = response.data.data.summary || {};

    const receivedActivities = response.data.data.recent_activities || [];
    activities.value = receivedActivities.map((activity) => ({
      icon: activity.icon || "📝",
      title: activity.title || "Atividade",
      time: activity.time || "Recente",
    }));
  } catch (requestError) {
    error.value = "Não foi possível carregar os dados do dashboard.";
  } finally {
    loading.value = false;
  }
};

onMounted(() => {
  loadDashboard();
});
</script>

<style scoped>
.dashboard {
  max-width: 1400px;
  margin: 0 auto;
}

.page-header {
  margin-bottom: 32px;
}

.page-header h2 {
  font-size: 32px;
  font-weight: 700;
  color: #111827;
  margin: 0 0 8px 0;
}

.subtitle {
  color: #6b7280;
  font-size: 16px;
  margin: 0;
}

.error-state {
  margin-bottom: 20px;
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fecaca;
  border-radius: 10px;
  padding: 14px 16px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
}

.retry-button {
  border: none;
  background: #b91c1c;
  color: #fff;
  border-radius: 8px;
  padding: 8px 12px;
  font-weight: 600;
  cursor: pointer;
}

.welcome-card {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: center;
  background: #ffffff;
  border-radius: 12px;
  padding: 18px 20px;
  margin-bottom: 24px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
}

.welcome-card h3 {
  margin: 0 0 6px;
  color: #111827;
}

.welcome-card p {
  margin: 0;
  color: #4b5563;
}

.logout-button {
  border: none;
  border-radius: 8px;
  background: #ef4444;
  color: #fff;
  padding: 10px 14px;
  font-weight: 600;
  cursor: pointer;
}

.logout-button:hover {
  background: #dc2626;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 24px;
  margin-bottom: 32px;
}

.dashboard-content {
  display: grid;
  grid-template-columns: 1fr;
  gap: 24px;
}

.card-section {
  background: white;
  border-radius: 12px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}

.card-header {
  padding: 20px 24px;
  border-bottom: 1px solid #e5e7eb;
}

.card-header h3 {
  font-size: 18px;
  font-weight: 600;
  color: #111827;
  margin: 0;
}

.card-body {
  padding: 24px;
}

.activity-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.activity-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 12px;
  border-radius: 8px;
  transition: background-color 0.2s;
}

.activity-item:hover {
  background-color: #f9fafb;
}

.activity-icon {
  font-size: 24px;
  width: 48px;
  height: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: #f3f4f6;
  border-radius: 10px;
}

.activity-content {
  flex: 1;
}

.activity-title {
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  margin: 0 0 4px 0;
}

.activity-time {
  font-size: 12px;
  color: #6b7280;
  margin: 0;
}

.empty-message {
  margin: 0;
  color: #6b7280;
}

@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }

  .page-header h2 {
    font-size: 24px;
  }

  .welcome-card {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
