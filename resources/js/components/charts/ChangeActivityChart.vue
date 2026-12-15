<template>
  <div v-if="hasData" class="dash-chart-box sm">
    <canvas ref="canvas" role="img" aria-label="Changements matériels par type d'équipement"></canvas>
  </div>
  <BaseEmptyState
    v-else
    title="Aucun changement sur la période"
    description="Les changements matériels validés, en attente ou rejetés s'afficheront ici."
  />
</template>

<script setup>
import { computed } from 'vue';
import BaseEmptyState from '../ui/BaseEmptyState.vue';
import { baseTooltip, chartTokens, useChart } from './chartHelpers';

const props = defineProps({
  labels: { type: Array, default: () => [] },
  values: { type: Array, default: () => [] },
});

const rows = computed(() => (props.labels || [])
  .map((label, index) => ({ label, value: Number(props.values?.[index]) || 0 }))
  .filter((row) => row.value > 0)
  .sort((a, b) => b.value - a.value)
  .slice(0, 8));

const hasData = computed(() => rows.value.length > 0);

const { canvas, refreshOnChange } = useChart(() => {
  if (!hasData.value) return null;
  const tokens = chartTokens();

  return {
    type: 'bar',
    data: {
      labels: rows.value.map((row) => row.label),
      datasets: [{
        label: 'Changements',
        data: rows.value.map((row) => row.value),
        backgroundColor: tokens.palette.slice(0, rows.value.length),
        borderRadius: 5,
        maxBarThickness: 38,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      layout: { padding: { top: 4, right: 4 } },
      plugins: {
        legend: { display: false },
        tooltip: baseTooltip(tokens, (context) => `${context.parsed.y ?? 0} changement(s)`),
      },
      scales: {
        x: {
          grid: { display: false },
          border: { color: tokens.grid },
          ticks: {
            color: tokens.text,
            font: { size: 11, family: 'Inter' },
            maxRotation: 35,
            autoSkip: false,
          },
        },
        y: {
          beginAtZero: true,
          ticks: { precision: 0, color: tokens.text, font: { size: 11, family: 'Inter' } },
          grid: { color: tokens.grid },
          border: { display: false },
        },
      },
    },
  };
});

refreshOnChange(() => [props.labels, props.values]);
</script>
