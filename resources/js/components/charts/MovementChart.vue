<template>
  <div v-if="hasData" class="dash-chart-box tall">
    <canvas ref="canvas" role="img" aria-label="Évolution des mouvements de stock"></canvas>
  </div>
  <BaseEmptyState
    v-else
    title="Aucun mouvement sur la période"
    description="Les entrées, sorties, retours et transferts apparaîtront ici selon la période et les filtres sélectionnés."
  />
</template>

<script setup>
import { computed } from 'vue';
import BaseEmptyState from '../ui/BaseEmptyState.vue';
import { baseTooltip, chartTokens, useChart } from './chartHelpers';

const props = defineProps({
  data: {
    type: Object,
    default: () => ({ labels: [], datasets: {}, keys: [] }),
  },
});

const hasData = computed(() => {
  const datasets = props.data?.datasets || {};
  return Object.values(datasets).some((values) => (values || []).some((value) => Number(value) > 0));
});

const { canvas, refreshOnChange } = useChart(() => {
  if (!hasData.value) return null;
  const tokens = chartTokens();
  const ds = props.data.datasets || {};
  const defs = [
    { key: 'entree', label: 'Entrées', color: tokens.success },
    { key: 'sortie', label: 'Sorties', color: tokens.danger },
    { key: 'retour', label: 'Retours', color: tokens.info },
    { key: 'transfert', label: 'Transferts', color: tokens.warning },
  ];

  return {
    type: 'line',
    data: {
      labels: props.data.labels || [],
      datasets: defs.map((def) => ({
        label: def.label,
        data: ds[def.key] || [],
        borderColor: def.color,
        backgroundColor: def.color,
        borderWidth: 2,
        pointRadius: 3,
        pointHoverRadius: 5,
        pointBackgroundColor: def.color,
        pointBorderColor: tokens.surface,
        pointBorderWidth: 1.5,
        tension: 0.32,
        fill: false,
      })),
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      layout: { padding: { top: 4, right: 4 } },
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            usePointStyle: true,
            pointStyle: 'circle',
            boxWidth: 8,
            boxHeight: 8,
            padding: 14,
            color: tokens.text,
            font: { size: 11, family: 'Inter' },
          },
        },
        tooltip: baseTooltip(tokens, (context) => `${context.dataset.label} : ${context.parsed.y ?? 0}`),
      },
      scales: {
        x: {
          grid: { display: false },
          border: { color: tokens.grid },
          ticks: {
            color: tokens.text,
            font: { size: 11, family: 'Inter' },
            maxRotation: 0,
            autoSkip: true,
            maxTicksLimit: 10,
          },
        },
        y: {
          beginAtZero: true,
          ticks: {
            precision: 0,
            color: tokens.text,
            font: { size: 11, family: 'Inter' },
          },
          grid: { color: tokens.grid },
          border: { display: false },
        },
      },
    },
  };
});

refreshOnChange(() => props.data);
</script>
