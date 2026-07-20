<template>
  <div class="stat-card" :class="`stat-card--${color}`">
    <div class="stat-card-header">
      <div class="stat-icon">{{ icon }}</div>
      <div class="stat-trend" :class="trendClass">
        {{ trend }}
      </div>
    </div>
    <div class="stat-card-body">
      <h3 class="stat-title">{{ title }}</h3>
      <p class="stat-value">{{ value }}</p>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  title: {
    type: String,
    required: true
  },
  value: {
    type: String,
    required: true
  },
  icon: {
    type: String,
    required: true
  },
  color: {
    type: String,
    default: 'blue',
    validator: (value) => ['blue', 'green', 'purple', 'orange', 'red'].includes(value)
  },
  trend: {
    type: String,
    default: ''
  }
});

const trendClass = computed(() => {
  if (!props.trend) return '';
  return props.trend.startsWith('+') ? 'trend-up' : 'trend-down';
});
</script>

<style scoped>
.stat-card {
  background: white;
  border-radius: 12px;
  padding: 24px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
  transition: transform 0.2s, box-shadow 0.2s;
  border-left: 4px solid;
}

.stat-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.stat-card--blue {
  border-left-color: #3b82f6;
}

.stat-card--green {
  border-left-color: #10b981;
}

.stat-card--purple {
  border-left-color: #8b5cf6;
}

.stat-card--orange {
  border-left-color: #f59e0b;
}

.stat-card--red {
  border-left-color: #ef4444;
}

.stat-card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.stat-icon {
  font-size: 32px;
  width: 56px;
  height: 56px;
  display: flex;
  align-items: center;
  justify-content: center;
  background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
  border-radius: 12px;
}

.stat-trend {
  font-size: 14px;
  font-weight: 600;
  padding: 4px 8px;
  border-radius: 6px;
}

.trend-up {
  color: #10b981;
  background-color: #d1fae5;
}

.trend-down {
  color: #ef4444;
  background-color: #fee2e2;
}

.stat-card-body {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.stat-title {
  font-size: 14px;
  font-weight: 500;
  color: #6b7280;
  margin: 0;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.stat-value {
  font-size: 28px;
  font-weight: 700;
  color: #111827;
  margin: 0;
}
</style>
