<template>
  <aside class="sidebar" :class="{ collapsed: isCollapsed }">
    <div class="sidebar-header">
      <div class="logo">
        <span v-if="!isCollapsed" class="logo-text">Gestão</span>
        <span class="logo-icon">📊</span>
      </div>
    </div>

    <nav class="sidebar-nav">
      <router-link
        :to="dashboardItem.path"
        class="nav-item"
        :class="{
          active:
            $route.path === dashboardItem.path ||
            $route.path.startsWith(dashboardItem.path + '/'),
        }"
      >
        <span class="nav-icon">{{ dashboardItem.icon }}</span>
        <span v-if="!isCollapsed" class="nav-label">{{
          dashboardItem.label
        }}</span>
      </router-link>

      <section v-for="group in menuGroups" :key="group.key" class="menu-group">
        <button
          v-if="!isCollapsed"
          type="button"
          class="group-button"
          @click="toggleGroup(group.key)"
        >
          <span>{{ group.label }}</span>
          <span>{{ openGroups[group.key] ? "▾" : "▸" }}</span>
        </button>

        <div v-show="isCollapsed || openGroups[group.key]" class="group-items">
          <router-link
            v-for="item in group.items"
            :key="item.path"
            :to="item.path"
            class="nav-item"
            :class="{
              active:
                $route.path === item.path ||
                $route.path.startsWith(item.path + '/'),
            }"
          >
            <span class="nav-icon">{{ item.icon }}</span>
            <span v-if="!isCollapsed" class="nav-label">{{ item.label }}</span>
          </router-link>
        </div>
      </section>
    </nav>
  </aside>
</template>

<script setup>
import { computed, reactive } from "vue";
import { useRoute } from "vue-router";

const route = useRoute();

const props = defineProps({
  collapsed: {
    type: Boolean,
    default: false,
  },
});

const isCollapsed = computed(() => props.collapsed);

const dashboardItem = { path: "/dashboard", label: "Dashboard", icon: "🏠" };

const menuGroups = [
  {
    key: "cadastros",
    label: "Cadastros",
    items: [
      { path: "/clientes", label: "Clientes", icon: "👥" },
      { path: "/fornecedores", label: "Fornecedores", icon: "🏢" },
      { path: "/produtos", label: "Produtos", icon: "📦" },
      { path: "/categorias", label: "Categorias", icon: "🏷️" },
      { path: "/unidades", label: "Unidades", icon: "📏" },
    ],
  },
  {
    key: "estoque",
    label: "Estoque",
    items: [
      { path: "/estoque", label: "Visão geral", icon: "🏬" },
      { path: "/estoque/movimentacoes", label: "Movimentações", icon: "↔️" },
      { path: "/estoque/entrada", label: "Entrada", icon: "⬇️" },
      { path: "/estoque/saida", label: "Saída", icon: "⬆️" },
      { path: "/estoque/ajuste", label: "Ajuste", icon: "🛠️" },
    ],
  },
  {
    key: "vendas",
    label: "Vendas",
    items: [
      { path: "/vendas", label: "Vendas", icon: "🧾" },
      { path: "/vendas/nova", label: "Nova venda", icon: "🛒" },
    ],
  },
  {
    key: "compras",
    label: "Compras",
    items: [
      { path: "/compras", label: "Compras", icon: "🧾" },
      { path: "/compras/nova", label: "Nova compra", icon: "🛍️" },
    ],
  },
  {
    key: "financeiro",
    label: "Financeiro",
    items: [
      {
        path: "/financeiro/contas-receber",
        label: "Contas a receber",
        icon: "💵",
      },
      { path: "/financeiro/contas-pagar", label: "Contas a pagar", icon: "💳" },
    ],
  },
  {
    key: "relatorios",
    label: "Relatórios",
    items: [{ path: "/relatorios", label: "Relatórios", icon: "📈" }],
  },
  {
    key: "administracao",
    label: "Administração",
    items: [
      { path: "/administracao/usuarios", label: "Usuários", icon: "👤" },
      { path: "/administracao/auditoria", label: "Auditoria", icon: "🕘" },
      { path: "/management", label: "Mensagens", icon: "✉️" },
    ],
  },
];

const isGroupActive = (group) => {
  return group.items.some(
    (item) => route.path === item.path || route.path.startsWith(item.path + "/")
  );
};

const openGroups = reactive(
  Object.fromEntries(
    menuGroups.map((group) => [group.key, isGroupActive(group)])
  )
);

const toggleGroup = (key) => {
  openGroups[key] = !openGroups[key];
};
</script>

<style scoped>
.sidebar {
  position: fixed;
  left: 0;
  top: 0;
  height: 100vh;
  width: 260px;
  background: linear-gradient(180deg, #1e293b 0%, #0f172a 100%);
  color: white;
  display: flex;
  flex-direction: column;
  transition: width 0.3s ease;
  z-index: 1000;
  box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
}

.sidebar.collapsed {
  width: 80px;
}

.sidebar-header {
  padding: 20px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.logo {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 20px;
  font-weight: bold;
}

.logo-icon {
  font-size: 28px;
}

.logo-text {
  color: #60a5fa;
}

.sidebar-nav {
  flex: 1;
  padding: 16px 0;
  overflow-y: auto;
}

.menu-group {
  margin-top: 8px;
}

.group-button {
  width: 100%;
  border: none;
  background: transparent;
  color: rgba(255, 255, 255, 0.65);
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 10px 20px;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  cursor: pointer;
}

.group-button:hover {
  color: rgba(255, 255, 255, 0.9);
}

.group-items {
  display: block;
}

.nav-item {
  display: flex;
  align-items: center;
  padding: 14px 20px;
  color: rgba(255, 255, 255, 0.7);
  text-decoration: none;
  transition: all 0.2s ease;
  gap: 12px;
  position: relative;
}

.nav-item:hover {
  background-color: rgba(255, 255, 255, 0.1);
  color: white;
}

.nav-item.active {
  background-color: rgba(96, 165, 250, 0.2);
  color: #60a5fa;
  border-left: 3px solid #60a5fa;
}

.nav-item.active::before {
  content: "";
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 3px;
  background: #60a5fa;
}

.nav-icon {
  font-size: 20px;
  min-width: 24px;
  text-align: center;
}

.nav-label {
  font-size: 15px;
  font-weight: 500;
}

.sidebar.collapsed .nav-label {
  display: none;
}

@media (max-width: 768px) {
  .sidebar {
    transform: translateX(-100%);
  }

  .sidebar.show {
    transform: translateX(0);
  }
}

/* Scrollbar styling */
.sidebar-nav::-webkit-scrollbar {
  width: 4px;
}

.sidebar-nav::-webkit-scrollbar-track {
  background: transparent;
}

.sidebar-nav::-webkit-scrollbar-thumb {
  background: rgba(255, 255, 255, 0.2);
  border-radius: 2px;
}

.sidebar-nav::-webkit-scrollbar-thumb:hover {
  background: rgba(255, 255, 255, 0.3);
}
</style>
