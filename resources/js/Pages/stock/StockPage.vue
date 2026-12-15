<template>
  <Head><title>Stock — Gestion Parc Informatique</title></Head>
  <app-layout>
    <template #header>
      <button @click="$inertia.visit('/dashboard')" class="grid place-items-center w-9 h-9 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-800 dark:hover:text-slate-100 transition" title="Retour au tableau de bord" aria-label="Retour au tableau de bord">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m7-7l-7 7 7 7"/></svg>
      </button>
    </template>

    <div class="lp-head">
      <div>
        <p class="lp-overline">Opérations</p>
        <div class="lp-title-row">
          <h1 class="lp-title">Vue stock</h1>
        </div>
        <p class="lp-desc">Suivez l'état du parc, les niveaux de stock et les mouvements récents.</p>
      </div>
      <div class="flex items-center gap-2 flex-wrap">
        <button @click="refresh" :disabled="refreshing" title="Actualiser" aria-label="Actualiser" class="btn btn-secondary">
          <svg class="w-4 h-4" :class="{ 'animate-spin': refreshing }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
          Actualiser
        </button>
        <Link href="/stock/items/create" class="btn btn-primary">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
          Nouvelle entrée
        </Link>
      </div>
    </div>

    <!-- Error banner -->
    <div v-if="hasError"
      class="mb-6 p-4 bg-red-50/80 dark:bg-red-900/20 border border-red-100 dark:border-red-800/50 rounded-2xl flex items-center gap-3 backdrop-blur-md shadow-sm">
      <svg class="w-5 h-5 text-red-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
      </svg>
      <p class="text-sm text-red-700 dark:text-red-300 flex-1">{{ errorMessage || 'Une erreur est survenue lors du chargement des données.' }}</p>
      <button @click="refresh" class="btn-premium text-sm font-semibold text-red-600 dark:text-red-400 hover:text-red-700 dark:hover:text-red-300 transition-colors bg-transparent border-0 shadow-none">Réessayer</button>
    </div>

    <!-- KPIs -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
      <template v-for="n in 4" :key="'s'+n">
      <div v-if="loading"
        class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-white/10 p-5 kpi-premium">
        <div class="flex items-center justify-between">
          <div class="space-y-3 flex-1">
            <div class="skeleton-premium h-3 w-2/3"></div>
            <div class="skeleton-premium h-8 w-1/3"></div>
          </div>
          <div class="skeleton-premium w-12 h-12 rounded-xl"></div>
        </div>
      </div>
      </template>

      <div v-if="!loading" @click="$inertia.visit('/stock/items')" @keydown.enter="$inertia.visit('/stock/items')" @keydown.space.prevent="$inertia.visit('/stock/items')" role="button" tabindex="0"
        class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-white/10 p-5 cursor-pointer hover:border-slate-300 dark:hover:border-white/20 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total équipements</p>
            <p class="text-3xl font-bold text-slate-900 dark:text-white mt-1.5 tabular-nums">{{ animatedStats.total }}</p>
          </div>
          <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-white/5 grid place-items-center shrink-0">
            <svg class="w-5 h-5 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
          </div>
        </div>
      </div>

      <div v-if="!loading" @click="$inertia.visit('/stock/items?status=en_stock')" @keydown.enter="$inertia.visit('/stock/items?status=en_stock')" @keydown.space.prevent="$inertia.visit('/stock/items?status=en_stock')" role="button" tabindex="0"
        class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-white/10 p-5 cursor-pointer hover:border-slate-300 dark:hover:border-white/20 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">En stock</p>
            <p class="text-3xl font-bold text-slate-900 dark:text-white mt-1.5 tabular-nums">{{ animatedStats.en_stock }}</p>
          </div>
          <div class="w-10 h-10 rounded-lg bg-emerald-500/10 grid place-items-center shrink-0">
            <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10"/></svg>
          </div>
        </div>
      </div>

      <div v-if="!loading" @click="$inertia.visit('/stock/items?status=affecte')" @keydown.enter="$inertia.visit('/stock/items?status=affecte')" @keydown.space.prevent="$inertia.visit('/stock/items?status=affecte')" role="button" tabindex="0"
        class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-white/10 p-5 cursor-pointer hover:border-slate-300 dark:hover:border-white/20 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Affectés</p>
            <p class="text-3xl font-bold text-slate-900 dark:text-white mt-1.5 tabular-nums">{{ animatedStats.affecte }}</p>
          </div>
          <div class="w-10 h-10 rounded-lg bg-slate-100 dark:bg-white/5 grid place-items-center shrink-0">
            <svg class="w-5 h-5 text-slate-500 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197"/></svg>
          </div>
        </div>
      </div>

      <div v-if="!loading" @click="$inertia.visit('/stock/items?status=en_reparation')" @keydown.enter="$inertia.visit('/stock/items?status=en_reparation')" @keydown.space.prevent="$inertia.visit('/stock/items?status=en_reparation')" role="button" tabindex="0"
        class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-white/10 p-5 cursor-pointer hover:border-slate-300 dark:hover:border-white/20 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">En réparation</p>
            <p class="text-3xl font-bold text-slate-900 dark:text-white mt-1.5 tabular-nums">{{ animatedStats.en_reparation }}</p>
          </div>
          <div class="w-10 h-10 rounded-lg bg-amber-500/10 grid place-items-center shrink-0">
            <svg class="w-5 h-5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.573-1.066z"/></svg>
          </div>
        </div>
      </div>

    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
      <!-- Répartition par catégorie (Chart) -->
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-white/10 p-6">
        <div class="flex items-center justify-between mb-5">
          <h2 class="text-base font-semibold text-slate-900 dark:text-white">Répartition par catégorie</h2>
          <div class="flex gap-1 bg-slate-100 dark:bg-white/10 rounded-lg p-0.5" v-if="stats.by_category?.length">
            <button @click="switchChartType('bar')"
              class="px-3 py-1.5 text-xs font-medium rounded-md transition-colors duration-150"
              :class="chartType === 'bar' ? 'bg-white dark:bg-slate-800 shadow-sm text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'">
              Barres
            </button>
            <button @click="switchChartType('doughnut')"
              class="px-3 py-1.5 text-xs font-medium rounded-md transition-colors duration-150"
              :class="chartType === 'doughnut' ? 'bg-white dark:bg-slate-800 shadow-sm text-slate-900 dark:text-white' : 'text-slate-500 dark:text-slate-400'">
              Anneau
            </button>
          </div>
        </div>
        <div v-if="loading" class="h-64 space-y-4 flex flex-col justify-center">
          <div v-for="n in 4" :key="n" class="skeleton-premium h-4" :style="{ width: (50 + Math.random() * 40) + '%' }"></div>
        </div>
        <div v-else-if="!stats.by_category?.length" class="h-64 flex items-center justify-center text-gray-400 dark:text-gray-500">
          <div class="text-center">
            <svg class="w-12 h-12 mx-auto mb-2 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
            </svg>
            <p class="text-sm font-medium">Aucune donnée</p>
          </div>
        </div>
        <div class="relative h-64" :class="{ 'hidden': !stats.by_category?.length }">
          <canvas ref="chartCanvas"></canvas>
        </div>
      </div>

      <!-- Derniers mouvements -->
      <div class="bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-white/10 p-6">
        <div class="flex items-center justify-between mb-5">
          <h2 class="text-base font-semibold text-gray-900 dark:text-white">Derniers mouvements</h2>
          <Link href="/stock/mouvements" class="text-sm font-semibold text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 transition-colors">Voir tout</Link>
        </div>
        <div v-if="loading">
          <div v-for="n in 4" :key="n" class="flex items-center justify-between p-3.5 bg-gray-50 dark:bg-white/5 rounded-xl mb-2.5">
            <div class="flex-1 space-y-2">
              <div class="skeleton-premium h-4 w-1/2"></div>
              <div class="skeleton-premium h-3 w-2/3"></div>
            </div>
            <div class="skeleton-premium h-6 w-20 rounded-full"></div>
          </div>
        </div>
        <div v-else-if="stats.recent_movements?.length" class="space-y-2.5">
          <div v-for="mov in stats.recent_movements" :key="mov.id"
               class="flex items-center gap-3 p-3.5 bg-gray-50 dark:bg-white/5 rounded-xl hover:bg-gray-100 dark:hover:bg-white/10 transition-colors duration-150 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
               @click="$inertia.visit('/stock/mouvements')" @keydown.enter="$inertia.visit('/stock/mouvements')" @keydown.space.prevent="$inertia.visit('/stock/mouvements')" role="button" tabindex="0">
            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold shrink-0"
                  :class="movementBadge(mov.movement_type)">
              {{ movementLabel(mov.movement_type) }}
            </span>
            <span class="flex-1 text-sm font-medium text-gray-700 dark:text-gray-200 truncate">{{ mov.item?.name }}</span>
            <span class="text-xs text-gray-400 dark:text-gray-500 shrink-0 font-semibold">{{ mov.quantity ?? 1 }}x</span>
            <span class="text-xs text-gray-400 dark:text-gray-500 shrink-0 font-medium">{{ formatDate(mov.movement_date) }}</span>
          </div>
        </div>
        <p v-else class="text-sm text-gray-400 dark:text-gray-500 text-center py-10 font-medium">Aucun mouvement</p>
      </div>
    </div>

  </app-layout>
</template>

<script>
import axios from 'axios';
import { Chart, registerables } from 'chart.js';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../AppLayout.vue';
Chart.register(...registerables);

export default {
  components: { AppLayout, Link },
  data() {
    return {
      loading: true,
      refreshing: false,
      hasError: false,
      errorMessage: '',
      stats: {
        total: 0, en_stock: 0, affecte: 0, en_reparation: 0, reforme: 0, perdu: 0,
        by_category: [],
        recent_movements: [],
      },
      animatedStats: {
        total: 0, en_stock: 0, affecte: 0, en_reparation: 0,
      },
      animationFrames: {},
      chartInstance: null,
      chartType: 'bar',
    };
  },
  watch: {
    'stats.total'(val) { this.animateCounter('total', val); },
    'stats.en_stock'(val) { this.animateCounter('en_stock', val); },
    'stats.affecte'(val) { this.animateCounter('affecte', val); },
    'stats.en_reparation'(val) { this.animateCounter('en_reparation', val); },
    'stats.by_category': {
      handler() { this.$nextTick(() => this.renderChart()); },
      deep: true,
    },
  },
  methods: {
    async fetchStats() {
      this.loading = true;
      this.hasError = false;
      try {
        const res = await axios.get('/api/stock/stats');
        const d = res.data.data;
        this.stats.total = d.total;
        this.stats.en_stock = d.en_stock;
        this.stats.affecte = d.affecte;
        this.stats.en_reparation = d.en_reparation;
        this.stats.reforme = d.reforme;
        this.stats.perdu = d.perdu;
        this.stats.by_category = d.by_category;
        this.stats.recent_movements = d.recent_movements;
        this.animatedStats.total = d.total;
        this.animatedStats.en_stock = d.en_stock;
        this.animatedStats.affecte = d.affecte;
        this.animatedStats.en_reparation = d.en_reparation;
      } catch {
        this.hasError = true;
        this.errorMessage = 'Impossible de charger les données du stock.';
      } finally {
        this.loading = false;
      }
    },
    async refresh() {
      if (this.refreshing) return;
      this.refreshing = true;
      this.hasError = false;
      await this.fetchStats();
      this.refreshing = false;
    },
    animateCounter(key, target) {
      // Un timer par compteur (cf. Dashboard : un timer partagé annule les autres).
      if (this.animationFrames[key]) {
        cancelAnimationFrame(this.animationFrames[key]);
      }
      const start = this.animatedStats[key] || 0;
      if (start === target) {
        this.animatedStats[key] = target;
        return;
      }
      const duration = 300;
      const startTime = performance.now();
      const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);
      const step = (currentTime) => {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const easedProgress = easeOutCubic(progress);
        this.animatedStats[key] = Math.round(start + (target - start) * easedProgress);
        if (progress < 1) {
          this.animationFrames[key] = requestAnimationFrame(step);
        } else {
          this.animationFrames[key] = null;
        }
      };
      this.animationFrames[key] = requestAnimationFrame(step);
    },
    renderChart() {
      if (this.chartInstance) {
        this.chartInstance.destroy();
        this.chartInstance = null;
      }
      if (!this.stats.by_category?.length) return;
      const ctx = this.$refs.chartCanvas?.getContext('2d');
      if (!ctx) return;
      const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const labels = this.stats.by_category.map(c => c.category?.name || 'Sans catégorie');
      const values = this.stats.by_category.map(c => c.total);
      const isDark = document.documentElement.classList.contains('dark');
      // Palette séquentielle sobre : camaïeu de bleus, lisible en clair comme en sombre.
      const colors = ['#1e40af', '#1d4ed8', '#2563eb', '#3b82f6', '#60a5fa', '#93c5fd', '#0ea5e9', '#38bdf8', '#7dd3fc', '#bae6fd', '#64748b', '#94a3b8'];
      const config = {
        type: this.chartType,
        data: {
          labels,
          datasets: [{
            label: 'Nombre d\'équipements',
            data: values,
            backgroundColor: colors.slice(0, labels.length),
            borderRadius: this.chartType === 'bar' ? 6 : 0,
            borderWidth: this.chartType === 'doughnut' ? 2 : 0,
            borderColor: isDark ? '#1F2937' : '#FFFFFF',
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: { duration: reduceMotion ? 0 : 300, easing: 'easeOutQuart' },
          cutout: this.chartType === 'doughnut' ? '50%' : undefined,
          onClick: (event, elements) => {
            if (elements.length > 0) {
              const index = elements[0].index;
              const catId = this.stats.by_category[index]?.category_id;
              if (catId) {
                this.$inertia.visit('/stock/items?category_id=' + catId);
              }
            }
          },
          plugins: {
            legend: this.chartType === 'doughnut' ? {
              position: 'bottom',
              labels: { usePointStyle: true, padding: 16, color: isDark ? '#9CA3AF' : '#6B7280', font: { size: 12 } },
            } : { display: false },
            tooltip: {
              backgroundColor: isDark ? 'rgba(31, 41, 55, 0.95)' : 'rgba(255, 255, 255, 0.95)',
              titleColor: isDark ? '#F3F4F6' : '#1F2937',
              bodyColor: isDark ? '#D1D5DB' : '#4B5563',
              borderColor: isDark ? '#374151' : '#E5E7EB',
              borderWidth: 1, padding: 12, cornerRadius: 8,
              callbacks: {
                label: (context) => {
                  const total = context.dataset.data.reduce((a, b) => a + b, 0);
                  const pct = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                  return `${context.label}: ${context.parsed} (${pct}%)`;
                },
              },
            },
          },
          scales: this.chartType === 'bar' ? {
            x: { ticks: { color: isDark ? '#9CA3AF' : '#6B7280' }, grid: { color: isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)' } },
            y: { beginAtZero: true, ticks: { stepSize: 1, color: isDark ? '#9CA3AF' : '#6B7280' }, grid: { color: isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)' } },
          } : undefined,
        },
      };
      this.chartInstance = new Chart(ctx, config);
    },
    switchChartType(type) {
      if (this.chartType === type) return;
      this.chartType = type;
      this.renderChart();
    },
    formatDate(date) {
      if (!date) return '-';
      return new Date(date).toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });
    },
    movementLabel(type) {
      const labels = {
        entree: 'Entrée', sortie: 'Sortie', retour: 'Retour', transfert: 'Transfert',
        reparation: 'Réparation', retour_reparation: 'Retour rép.', reforme: 'Réforme',
      };
      return labels[type] || type;
    },
    movementBadge(type) {
      const classes = {
        entree: 'bg-green-100 text-green-700 dark:bg-green-900/50 dark:text-green-300',
        sortie: 'bg-blue-100 text-blue-700 dark:bg-blue-900/50 dark:text-blue-300',
        retour: 'bg-teal-100 text-teal-700 dark:bg-teal-900/50 dark:text-teal-300',
        transfert: 'bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-300',
        reparation: 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300',
        retour_reparation: 'bg-cyan-100 text-cyan-700 dark:bg-cyan-900/50 dark:text-cyan-300',
        reforme: 'bg-red-100 text-red-700 dark:bg-red-900/50 dark:text-red-300',
      };
      return classes[type] || 'bg-gray-100 text-gray-700';
    },
  },
  mounted() {
    this.fetchStats();
    this._refreshHandler = () => this.fetchStats();
    document.addEventListener('inertia:success', this._refreshHandler);
  },
  beforeUnmount() {
    document.removeEventListener('inertia:success', this._refreshHandler);
    Object.values(this.animationFrames || {}).forEach((id) => {
      if (id) cancelAnimationFrame(id);
    });
    if (this.chartInstance) {
      this.chartInstance.destroy();
    }
  },
};
</script>
