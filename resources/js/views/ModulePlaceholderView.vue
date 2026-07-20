<template>
  <section class="placeholder-page">
    <header class="placeholder-header">
      <h2>{{ title }}</h2>
      <p>{{ description }}</p>
    </header>

    <article class="placeholder-card">
      <h3>Modulo em desenvolvimento</h3>
      <p>Este modulo sera implementado em uma próxima etapa do ERP.</p>
    </article>
  </section>
</template>

<script setup>
import { computed } from "vue";
import { useRoute } from "vue-router";

const route = useRoute();

const title = computed(() => route.meta.title || "Modulo");
const description = computed(
  () => route.meta.description || "Funcionalidade em fase de implementacao."
);
</script>

<style scoped>
.placeholder-page {
  max-width: 1100px;
  margin: 0 auto;
}

.placeholder-header {
  margin-bottom: 20px;
}

.placeholder-header h2 {
  margin: 0;
  font-size: 28px;
  color: #111827;
}

.placeholder-header p {
  margin: 8px 0 0;
  color: #6b7280;
}

.placeholder-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}

.placeholder-card h3 {
  margin: 0 0 8px;
  color: #1f2937;
}

.placeholder-card p {
  margin: 0;
  color: #4b5563;
}
</style>
