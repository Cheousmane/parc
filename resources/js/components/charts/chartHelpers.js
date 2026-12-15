import { Chart, registerables } from 'chart.js';
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

Chart.register(...registerables);

export function chartTokens() {
  const isDark = document.documentElement.classList.contains('dark');

  return {
    isDark,
    text: isDark ? '#94a3b8' : '#64748b',
    title: isDark ? '#f1f5f9' : '#172033',
    grid: isDark ? 'rgba(255,255,255,0.07)' : 'rgba(15,23,42,0.07)',
    surface: isDark ? '#101827' : '#ffffff',
    tooltipTitle: isDark ? '#f1f5f9' : '#172033',
    tooltipBody: isDark ? '#cbd5e1' : '#475569',
    tooltipBorder: isDark ? '#1e293b' : '#e2e8f0',
    brand: isDark ? '#60a5fa' : '#1e40af',
    brand2: isDark ? '#38bdf8' : '#2563eb',
    success: isDark ? '#34d399' : '#059669',
    warning: isDark ? '#fbbf24' : '#d97706',
    danger: isDark ? '#f87171' : '#dc2626',
    info: isDark ? '#38bdf8' : '#0284c7',
    purple: isDark ? '#a78bfa' : '#7c3aed',
    slate: isDark ? '#94a3b8' : '#64748b',
    palette: isDark
      ? ['#60a5fa', '#38bdf8', '#34d399', '#fbbf24', '#f87171', '#a78bfa', '#2dd4bf', '#94a3b8']
      : ['#1e40af', '#2563eb', '#059669', '#d97706', '#dc2626', '#7c3aed', '#0284c7', '#64748b'],
  };
}

export function baseTooltip(tokens, formatter) {
  return {
    backgroundColor: tokens.surface,
    titleColor: tokens.tooltipTitle,
    bodyColor: tokens.tooltipBody,
    borderColor: tokens.tooltipBorder,
    borderWidth: 1,
    padding: 10,
    cornerRadius: 8,
    displayColors: true,
    boxWidth: 8,
    boxHeight: 8,
    boxPadding: 4,
    callbacks: formatter ? { label: formatter } : {},
  };
}

export function useChart(buildConfig) {
  const canvas = ref(null);
  let instance = null;

  function destroy() {
    if (instance) {
      instance.destroy();
      instance = null;
    }
  }

  function render() {
    destroy();
    const ctx = canvas.value?.getContext('2d');
    if (!ctx) return;
    const config = buildConfig();
    if (!config) return;
    instance = new Chart(ctx, config);
  }

  const onThemeChanged = () => render();

  onMounted(() => {
    render();
    window.addEventListener('theme-changed', onThemeChanged);
  });

  onBeforeUnmount(() => {
    window.removeEventListener('theme-changed', onThemeChanged);
    destroy();
  });

  function refreshOnChange(source, options = { deep: true, flush: 'post' }) {
    watch(source, async () => {
      await nextTick();
      render();
    }, options);
  }

  return { canvas, render, refreshOnChange, destroy };
}
