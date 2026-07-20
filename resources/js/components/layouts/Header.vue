<template>
  <header class="header">
    <div class="header-left">
      <button class="sidebar-toggle" @click="$emit('toggle-sidebar')">
        <span>☰</span>
      </button>
      <h1 class="page-title">{{ currentPageTitle }}</h1>
    </div>
    <div class="header-right">
      <div class="user-menu">
        <div class="user-info">
          <span class="user-name">{{ userName }}</span>
          <button class="logout-button" type="button" @click="handleLogout">
            Sair
          </button>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed, onMounted } from "vue";
import { useRoute, useRouter } from "vue-router";
import {
  authState,
  fetchAuthenticatedUser,
  logout,
} from "../../service/AuthService";

defineEmits(["toggle-sidebar"]);

const route = useRoute();
const router = useRouter();

const currentPageTitle = computed(() => {
  return route.meta.title || "Dashboard";
});

const userName = computed(() => {
  return authState.user?.name || "Usuário";
});

const handleLogout = async () => {
  await logout();
  await router.replace({ name: "login" });
};

onMounted(() => {
  if (!authState.loaded) {
    fetchAuthenticatedUser().catch(() => null);
  }
});
</script>

<style scoped>
.header {
  background: white;
  padding: 16px 24px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
  border-bottom: 1px solid #e5e7eb;
  position: sticky;
  top: 0;
  z-index: 100;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 16px;
}

.sidebar-toggle {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  padding: 8px;
  border-radius: 6px;
  transition: background-color 0.2s;
  color: #374151;
}

.sidebar-toggle:hover {
  background-color: #f3f4f6;
}

.page-title {
  font-size: 24px;
  font-weight: 600;
  color: #111827;
  margin: 0;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 16px;
}

.user-menu {
  display: flex;
  align-items: center;
  gap: 12px;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 12px;
}

.user-name {
  font-weight: 500;
  color: #374151;
  font-size: 14px;
}

.logout-button {
  border: none;
  border-radius: 6px;
  background: #ef4444;
  color: #fff;
  padding: 6px 10px;
  font-size: 12px;
  font-weight: 600;
  cursor: pointer;
}

.logout-button:hover {
  background: #dc2626;
}

@media (max-width: 768px) {
  .page-title {
    font-size: 18px;
  }

  .user-name {
    display: none;
  }
}
</style>
