<template>
  <div v-if="hasData" class="dash-chart-box">
    <canvas ref="canvas" role="img" aria-label="Répartition du parc actif par catégorie"></canvas>
  </div>
  <BaseEmptyState
    v-else
    title="Aucune catégorie à afficher"
    description="Ajoutez des équipements ou ajustez les filtres du dashboard."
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
const hasData = computed(() => rows.value.length > 0);

const { canvas, refreshOnChange } = useChart(() => {
  if (!hasData.value) return null;
  const tokens = chartTokens();

  return {
    type: 'bar',
    data: {
      labels: rows.value.map((item) => item.name),
      datasets: [{
        label: 'Unités',
        data: rows.value.map((item) => Number(item.value) || 0),
        backgroundColor: tokens.brand2,
        hoverBackgroundColor: tokens.brand,
        borderRadius: 5,
        maxBarThickness: 26,
      }],
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      layout: { padding: { right: 8 } },
      plugins: {
        legend: { display: false },
        tooltip: baseTooltip(tokens, (context) => {
          const row = rows.value[context.dataIndex];
          const parts = [`${context.parsed.x} unité(s)`];
          if (row) {
            parts.push(`${row.available} dispo.`, `${row.assigned} affecté(s)`);
            if (row.maintenance) parts.push(`${row.maintenance} maintenance`);
          }
          return parts.join(' · ');
        }),
      },
      scales: {
        x: {
          beginAtZero: true,
          ticks: { precision: 0, color: tokens.text, font: { size: 11, family: 'Inter' } },
          grid: { color: tokens.grid },
          border: { display: false },
        },
        y: {
          grid: { display: false },
          border: { color: tokens.grid },
          ticks: { color: tokens.text, font: { size: 11, family: 'Inter' } },
        },
      },
    },
  };
});

refreshOnChange(() => props.items);
</script>
