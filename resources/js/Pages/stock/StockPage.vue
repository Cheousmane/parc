<template>
  <Head><title>Vue stock — Gestion Parc Informatique CALME MALI</title></Head>
  <app-layout>
    <template #header>
      <button
        @click="$inertia.visit('/dashboard')"
        class="icon-btn"
        title="Retour au tableau de bord"
        aria-label="Retour au tableau de bord"
      >
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 12H5m7-7l-7 7 7 7" />
        </svg>
      </button>
    </template>

    <div class="dash-page">
      <!-- En-tête -->
      <header class="dash-head">
        <div class="min-w-0">
          <p class="dash-overline">Opérations</p>
          <h1 class="dash-title">Vue stock</h1>
          <p class="dash-subtitle">Suivez l'état du parc, les niveaux de stock et les mouvements récents.</p>
        </div>
        <div class="dash-head-actions">
          <span v-if="lastUpdated" class="dash-updated" :title="formatDateTime(lastUpdated.toISOString())">
            <span class="dash-updated-dot" aria-hidden="true"></span>
            Actualisé {{ formatTime(lastUpdated.toISOString()) }}
          </span>
          <BaseButton
            variant="secondary"
            size="sm"
            :loading="refreshing"
            title="Actualiser les données du stock"
            aria-label="Actualiser les données du stock"
            @click="refresh"
          >
            <svg v-if="!refreshing" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Actualiser
          </BaseButton>
          <Link href="/stock/items/create" class="btn btn-primary btn-sm">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
            </svg>
            Nouvelle entrée
          </Link>
        </div>
      </header>

      <!-- Erreur -->
      <BaseAlert
        v-if="hasError"
        variant="danger"
        title="Impossible de charger les données du stock."
      >
        {{ errorMessage || 'Une erreur est survenue lors du chargement des données.' }}
        <template #action>
          <BaseButton variant="secondary" size="sm" @click="refresh">Réessayer</BaseButton>
        </template>
      </BaseAlert>

      <!-- KPI -->
      <section class="dash-kpi-grid" aria-label="Indicateurs du stock">
        <template v-if="loading && !hasLoaded">
          <div v-for="n in 4" :key="`kpi-sk-${n}`" class="card dash-kpi-card">
            <div class="dash-kpi-top">
              <div class="w-full">
                <BaseSkeleton width="55%" height="10px" />
                <div class="mt-3"><BaseSkeleton width="42%" height="30px" /></div>
              </div>
            </div>
            <BaseSkeleton width="70%" height="9px" />
            <BaseSkeleton width="100%" height="4px" />
          </div>
        </template>

        <template v-else>
          <component
            :is="'button'"
            v-for="kpi in kpiCards"
            :key="kpi.key"
            type="button"
            class="card dash-kpi-card clickable"
            :aria-label="`${kpi.label} : ${animatedStats[kpi.key]} — voir les équipements`"
            @click="$inertia.visit(kpi.link)"
          >
            <div class="dash-kpi-top">
              <div class="min-w-0">
                <p class="dash-kpi-label">{{ kpi.label }}</p>
                <p class="dash-kpi-value mt-1.5">{{ formatNumber(animatedStats[kpi.key]) }}</p>
              </div>
              <span class="dash-kpi-icon" :style="{ background: kpi.iconBg, color: kpi.color }" aria-hidden="true">
                <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" :d="kpi.icon" />
                </svg>
              </span>
            </div>

            <div class="dash-kpi-bar" aria-hidden="true">
              <span :style="{ width: kpiPct(kpi.key) + '%', background: kpi.barColor }"></span>
            </div>

            <div class="dash-kpi-foot">
              <span>
                <strong class="dash-kpi-share tnum">{{ kpi.key === 'total' ? '100' : kpiPct(kpi.key) }} %</strong>
                {{ kpi.key === 'total' ? 'des références' : 'des références' }}
              </span>
              <span class="truncate">Références · temps réel</span>
            </div>
          </component>
        </template>
      </section>

      <!-- Analyse & mouvements -->
      <section class="dash-grid-2" aria-label="Analyse du stock">
        <!-- Répartition par catégorie -->
        <article class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Répartition par catégorie</h2>
              <p class="dash-panel-sub">Nombre d'équipements par référentiel catégorie</p>
            </div>
            <div v-if="stats.by_category?.length" class="seg" role="group" aria-label="Type de graphique">
              <button
                type="button"
                class="seg-item"
                :aria-pressed="chartType === 'bar' ? 'true' : 'false'"
                @click="switchChartType('bar')"
              >Barres</button>
              <button
                type="button"
                class="seg-item"
                :aria-pressed="chartType === 'doughnut' ? 'true' : 'false'"
                @click="switchChartType('doughnut')"
              >Anneau</button>
            </div>
          </header>
          <div class="dash-panel-body">
            <div v-if="loading && !hasLoaded" class="dash-chart-box flex flex-col justify-center gap-3">
              <BaseSkeleton v-for="n in 5" :key="n" :width="(45 + n * 9) + '%'" height="14px" />
            </div>
            <template v-else>
              <BaseEmptyState
                v-if="!stats.by_category?.length"
                title="Aucune catégorie à afficher"
                description="Ajoutez des équipements ou vérifiez le référentiel des catégories."
              />
              <div v-show="stats.by_category?.length" class="dash-chart-box">
                <canvas ref="chartCanvas" role="img" aria-label="Répartition des équipements par catégorie"></canvas>
              </div>
              <div class="dash-activity-chips mt-4">
                <span class="dash-chip" style="color: var(--ink-3)">
                  Réformés <strong class="tnum" style="color: var(--ink)">{{ formatNumber(stats.reforme) }}</strong>
                </span>
                <span class="dash-chip" style="color: var(--ink-3)">
                  Perdus <strong class="tnum" style="color: var(--ink)">{{ formatNumber(stats.perdu) }}</strong>
                </span>
              </div>
            </template>
          </div>
        </article>

        <!-- Derniers mouvements -->
        <article class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Derniers mouvements</h2>
              <p class="dash-panel-sub">Entrées, sorties, retours, transferts et SAV</p>
            </div>
            <BaseButton variant="ghost" size="sm" @click="$inertia.visit('/stock/mouvements')">
              Tout voir
            </BaseButton>
          </header>

          <div v-if="loading && !hasLoaded" class="p-4 space-y-2.5">
            <div v-for="n in 4" :key="n" class="flex items-center gap-3 p-3 rounded-xl" style="background: var(--surface-2)">
              <BaseSkeleton width="76px" height="22px" rounded="999px" />
              <div class="flex-1 space-y-2">
                <BaseSkeleton width="55%" height="11px" />
                <BaseSkeleton width="35%" height="9px" />
              </div>
            </div>
          </div>
          <BaseEmptyState
            v-else-if="!stats.recent_movements?.length"
            title="Aucun mouvement récent"
            description="Les opérations de stock enregistrées apparaîtront ici."
          />
          <div v-else class="dash-feed">
            <button
              v-for="mov in stats.recent_movements"
              :key="mov.id"
              type="button"
              class="dash-feed-item"
              @click="$inertia.visit('/stock/mouvements')"
            >
              <BaseBadge :variant="movementVariant(mov.movement_type)" class="shrink-0 justify-center uppercase tracking-wide text-[10px]" style="min-width: 82px">
                {{ movementLabel(mov.movement_type) }}
              </BaseBadge>
              <span class="dash-feed-main">
                <span class="dash-feed-title">{{ mov.item?.name || ('Équipement #' + mov.item_id) }}</span>
                <span class="dash-feed-sub">{{ formatDate(mov.movement_date) }}</span>
              </span>
              <span class="text-[12px] font-bold tnum shrink-0" style="color: var(--ink-2)">×{{ mov.quantity ?? 1 }}</span>
            </button>
          </div>
        </article>
      </section>
    </div>
  </app-layout>
</template>

<script>
import axios from 'axios';
import { Chart } from 'chart.js';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../AppLayout.vue';
import BaseButton from '../../components/ui/BaseButton.vue';
import BaseBadge from '../../components/ui/BaseBadge.vue';
import BaseAlert from '../../components/ui/BaseAlert.vue';
import BaseSkeleton from '../../components/ui/BaseSkeleton.vue';
import BaseEmptyState from '../../components/ui/BaseEmptyState.vue';
import { baseTooltip, chartTokens } from '../../components/charts/chartHelpers';

export default {
  components: {
    AppLayout,
    Link,
    BaseButton,
    BaseBadge,
    BaseAlert,
    BaseSkeleton,
    BaseEmptyState,
  },
  data() {
    return {
      loading: true,
      hasLoaded: false,
      refreshing: false,
      hasError: false,
      errorMessage: '',
      lastUpdated: null,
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
  computed: {
    kpiCards() {
      return [
        {
          key: 'total', label: 'Total équipements', link: '/stock/items',
          color: 'var(--brand)', iconBg: 'var(--brand-soft)', barColor: 'var(--brand-2)',
          icon: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        },
        {
          key: 'en_stock', label: 'En stock', link: '/stock/items?status=en_stock',
          color: 'var(--success)', iconBg: 'var(--success-soft)', barColor: 'var(--success)',
          icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        },
        {
          key: 'affecte', label: 'Affectés', link: '/stock/items?status=affecte',
          color: 'var(--brand-2)', iconBg: 'var(--brand-soft)', barColor: 'var(--brand-2)',
          icon: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        },
        {
          key: 'en_reparation', label: 'En réparation', link: '/stock/items?status=en_reparation',
          color: 'var(--warning)', iconBg: 'var(--warning-soft)', barColor: 'var(--warning)',
          icon: 'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085',
        },
      ];
    },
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
        this.stats.by_category = d.by_category || [];
        this.stats.recent_movements = d.recent_movements || [];
        this.hasLoaded = true;
        this.lastUpdated = new Date();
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
      if (this.animationFrames[key]) {
        cancelAnimationFrame(this.animationFrames[key]);
      }
      const value = Number(target) || 0;
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        this.animatedStats[key] = value;
        return;
      }
      const start = this.animatedStats[key] || 0;
      if (start === value) {
        this.animatedStats[key] = value;
        return;
      }
      const duration = 300;
      const startTime = performance.now();
      const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);
      const step = (currentTime) => {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        const easedProgress = easeOutCubic(progress);
        this.animatedStats[key] = Math.round(start + (value - start) * easedProgress);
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

      const tokens = chartTokens();
      const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      const rows = this.stats.by_category.map((c) => ({
        id: c.category_id,
        label: c.category?.name || 'Sans catégorie',
        value: Number(c.total) || 0,
      }));
      const labels = rows.map((r) => r.label);
      const values = rows.map((r) => r.value);
      const isDoughnut = this.chartType === 'doughnut';

      this.chartInstance = new Chart(ctx, {
        type: this.chartType,
        data: {
          labels,
          datasets: [{
            label: "Nombre d'équipements",
            data: values,
            backgroundColor: isDoughnut ? tokens.palette.slice(0, labels.length) : tokens.brand2,
            hoverBackgroundColor: isDoughnut ? undefined : tokens.brand,
            borderRadius: isDoughnut ? 0 : 5,
            borderWidth: isDoughnut ? 2 : 0,
            borderColor: tokens.surface,
            maxBarThickness: 34,
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: { duration: reduceMotion ? 0 : 300, easing: 'easeOutQuart' },
          cutout: isDoughnut ? '58%' : undefined,
          onClick: (event, elements) => {
            if (elements.length > 0) {
              const catId = rows[elements[0].index]?.id;
              if (catId) this.$inertia.visit('/stock/items?category_id=' + catId);
            }
          },
          plugins: {
            legend: isDoughnut ? {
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
            } : { display: false },
            tooltip: baseTooltip(tokens, (context) => {
              const value = context.parsed.x ?? context.parsed.y ?? context.parsed ?? 0;
              const total = values.reduce((a, b) => a + b, 0);
              const pct = total > 0 ? ((value / total) * 100).toFixed(1) : '0.0';
              return `${context.label} : ${value} équipement(s) · ${pct} %`;
            }),
          },
          scales: isDoughnut ? undefined : {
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
      });
    },
    switchChartType(type) {
      if (this.chartType === type) return;
      this.chartType = type;
      this.$nextTick(() => this.renderChart());
    },
    onThemeChanged() {
      this.$nextTick(() => this.renderChart());
    },
    kpiPct(key) {
      const total = Number(this.stats.total) || 0;
      if (!total) return 0;
      const value = Number(this.animatedStats[key]) || 0;
      return Math.min(100, Math.round((value / total) * 100));
    },
    formatNumber(value) {
      return new Intl.NumberFormat('fr-FR').format(Number(value) || 0);
    },
    formatDate(date) {
      if (!date) return '—';
      const d = new Date(date);
      if (Number.isNaN(d.getTime())) return '—';
      return d.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
    },
    formatDateTime(value) {
      if (!value) return '—';
      const d = new Date(value);
      if (Number.isNaN(d.getTime())) return '—';
      return d.toLocaleDateString('fr-FR', {
        day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
      });
    },
    formatTime(value) {
      if (!value) return '';
      const d = new Date(value);
      if (Number.isNaN(d.getTime())) return '';
      return d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    },
    movementLabel(type) {
      const labels = {
        entree: 'Entrée', sortie: 'Sortie', retour: 'Retour', transfert: 'Transfert',
        reparation: 'Réparation', retour_reparation: 'Retour rép.', reforme: 'Réforme',
      };
      return labels[type] || type;
    },
    movementVariant(type) {
      const variants = {
        entree: 'success', sortie: 'danger', retour: 'info', transfert: 'warning',
        reparation: 'warning', retour_reparation: 'info', reforme: 'neutral',
      };
      return variants[type] || 'neutral';
    },
  },
  mounted() {
    this.fetchStats();
    this._refreshHandler = () => this.fetchStats();
    document.addEventListener('inertia:success', this._refreshHandler);
    window.addEventListener('theme-changed', this.onThemeChanged);
  },
  beforeUnmount() {
    document.removeEventListener('inertia:success', this._refreshHandler);
    window.removeEventListener('theme-changed', this.onThemeChanged);
    Object.values(this.animationFrames || {}).forEach((id) => {
      if (id) cancelAnimationFrame(id);
    });
    if (this.chartInstance) {
      this.chartInstance.destroy();
      this.chartInstance = null;
    }
  },
};
</script>
