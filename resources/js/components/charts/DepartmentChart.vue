<template>
  <div v-if="hasData" class="dash-chart-box">
    <canvas ref="canvas" role="img" aria-label="Répartition du parc actif par département ou localisation"></canvas>
  </div>
  <BaseEmptyState
    v-else
    title="Aucune localisation à afficher"
    description="Renseignez la localisation des équipements ou ajustez les filtres du dashboard."
  />
</template>

<script setup>
import { computed } from 'vue';
import BaseEmptyState from '../ui/BaseEmptyState.vue';
import { baseTooltip, chartTokens, useChart } from './chartHelpers';

const props = defineProps({
  items: { type: Array, default: () => [] },
});

const rows = computed(() => (props.items || []).filter((item) => Number(item.value) > 0).slice(0, 8));
const total = computed(() => rows.value.reduce((sum, item) => sum + (Number(item.value) || 0), 0));
const hasData = computed(() => rows.value.length > 0);

const { canvas, refreshOnChange } = useChart(() => {
  if (!hasData.value) return null;
  const tokens = chartTokens();

  return {
    type: 'doughnut',
    data: {
      labels: rows.value.map((item) => item.name),
      datasets: [{
        data: rows.value.map((item) => Number(item.value) || 0),
        backgroundColor: tokens.palette.slice(0, rows.value.length),
        borderColor: tokens.surface,
        borderWidth: 2,
        hoverOffset: 4,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '58%',
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            usePointStyle: true,
            pointStyle: 'circle',
            boxWidth: 8,
            boxHeight: 8,
            padding: 12,
            color: tokens.text,
            font: { size: 11, family: 'Inter' },
          },
        },
        tooltip: baseTooltip(tokens, (context) => {
          const value = context.parsed || 0;
          const pct = total.value > 0 ? ((value / total.value) * 100).toFixed(1) : '0.0';
          return `${context.label} : ${value} unité(s) · ${pct} %`;
        }),
      },
    },
  };
});

refreshOnChange(() => props.items);
</script>
