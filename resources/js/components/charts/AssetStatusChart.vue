<template>
  <div v-if="hasData" class="dash-chart-box sm">
    <canvas ref="canvas" role="img" :aria-label="ariaLabel"></canvas>
  </div>
  <BaseEmptyState
    v-else
    title="Aucun équipement actif"
    description="Les équipements réformés ou perdus sont exclus du parc actif."
  />
</template>

<script setup>
import { computed } from 'vue';
import BaseEmptyState from '../ui/BaseEmptyState.vue';
import { baseTooltip, chartTokens, useChart } from './chartHelpers';

const props = defineProps({
  items: { type: Array, default: () => [] },
});

const total = computed(() => (props.items || []).reduce((sum, item) => sum + (Number(item.value) || 0), 0));
const hasData = computed(() => total.value > 0);

const ariaLabel = computed(() => (props.items || [])
  .map((item) => `${item.label} : ${item.value}`)
  .join(', '));

const { canvas, refreshOnChange } = useChart(() => {
  if (!hasData.value) return null;
  const tokens = chartTokens();
  const labels = props.items.map((item) => item.label);
  const values = props.items.map((item) => Number(item.value) || 0);
  const palette = props.items.map((item) => {
    if (item.key === 'available') return tokens.success;
    if (item.key === 'assigned') return tokens.brand2;
    if (item.key === 'maintenance') return tokens.warning;
    return tokens.slate;
  });
  const centerValue = total.value;

  const centerTextPlugin = {
    id: 'dashCenterText',
    afterDraw(chart) {
      const { ctx, chartArea } = chart;
      if (!chartArea) return;
      const x = (chartArea.left + chartArea.right) / 2;
      const y = (chartArea.top + chartArea.bottom) / 2;
      ctx.save();
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillStyle = tokens.title;
      ctx.font = '700 22px Inter, sans-serif';
      ctx.fillText(String(centerValue), x, y - 7);
      ctx.fillStyle = tokens.text;
      ctx.font = '500 11px Inter, sans-serif';
      ctx.fillText('unités actives', x, y + 13);
      ctx.restore();
    },
  };

  return {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data: values,
        backgroundColor: palette,
        borderColor: tokens.surface,
        borderWidth: 2,
        hoverOffset: 5,
      }],
    },
    plugins: [centerTextPlugin],
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '64%',
      layout: { padding: 4 },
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
