<template>
  <div>
    <!-- ================= Barre de période ================= -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
      <div class="flex flex-wrap items-center gap-2">
        <div class="seg" role="group" aria-label="Période d'analyse">
          <button v-for="p in periods" :key="p.value" type="button" class="seg-item"
            :aria-pressed="selectedPeriod === p.value ? 'true' : 'false'"
            @click="setPeriod(p.value)">
            <span class="hidden sm:inline">{{ p.label }}</span>
            <span class="sm:hidden">{{ p.short }}</span>
          </button>
        </div>
        <template v-if="selectedPeriod === 'custom'">
          <input type="date" v-model="customFrom" @change="refresh" class="field-input field-input-sm" style="width: 8.5rem" aria-label="Du" />
          <span class="text-[12px]" style="color: var(--ink-3)">au</span>
          <input type="date" v-model="customTo" @change="refresh" class="field-input field-input-sm" style="width: 8.5rem" aria-label="Au" />
        </template>
      </div>
      <div class="flex items-center gap-2">
        <span class="hidden sm:inline text-[11.5px]" style="color: var(--ink-3)">{{ rangeLabel }}</span>
        <button @click="refresh" :disabled="refreshing" class="btn btn-secondary btn-icon" title="Actualiser" aria-label="Actualiser les données">
          <svg class="w-4 h-4" :class="{ 'animate-spin': refreshing }" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
          </svg>
        </button>
      </div>
    </div>

    <!-- ================= Alertes ================= -->
    <section v-if="!loading && alertsCount > 0" class="card mb-4 overflow-hidden" aria-label="Points d'attention">
      <div class="grid divide-y md:divide-y-0 md:divide-x divide-[var(--line)]"
        :class="{ 'md:grid-cols-1': activeAlerts === 1, 'md:grid-cols-2': activeAlerts === 2, 'md:grid-cols-3': activeAlerts === 3 }">
        <button v-if="alerts.warranty_expired" @click="goToStock({})"
          class="flex items-start gap-3 p-3.5 text-left transition-colors hover:bg-[var(--surface-2)]">
          <span class="w-7 h-7 rounded-md grid place-items-center shrink-0" style="background: var(--danger-soft); color: var(--danger)">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
          </span>
          <span class="min-w-0">
            <span class="block text-[12.5px] font-semibold" style="color: var(--ink)">{{ alerts.warranty_expired }} garantie(s) expirée(s)</span>
            <span class="block text-[11.5px]" style="color: var(--ink-3)">Vérifier l'état du parc</span>
          </span>
        </button>

        <button v-if="alerts.warranty_expiring" @click="goToStock({})"
          class="flex items-start gap-3 p-3.5 text-left transition-colors hover:bg-[var(--surface-2)]">
          <span class="w-7 h-7 rounded-md grid place-items-center shrink-0" style="background: var(--warning-soft); color: var(--warning)">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          </span>
          <span class="min-w-0">
            <span class="block text-[12.5px] font-semibold" style="color: var(--ink)">{{ alerts.warranty_expiring }} garantie(s) &lt; 30 jours</span>
            <span class="block text-[11.5px]" style="color: var(--ink-3)">Anticiper renouvellement ou extension</span>
          </span>
        </button>

        <button v-if="alerts.low_stock" @click="goToStock({ status: 'en_stock' })"
          class="flex items-start gap-3 p-3.5 text-left transition-colors hover:bg-[var(--surface-2)]">
          <span class="w-7 h-7 rounded-md grid place-items-center shrink-0" style="background: var(--brand-soft); color: var(--brand)">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
          </span>
          <span class="min-w-0">
            <span class="block text-[12.5px] font-semibold" style="color: var(--ink)">{{ alerts.low_stock }} référence(s) en stock bas</span>
            <span class="block text-[11.5px]" style="color: var(--ink-3)">Penser réassort ou commande</span>
          </span>
        </button>
      </div>
    </section>

    <!-- ================= Erreur ================= -->
    <div v-if="hasError" class="alert-strip alert-danger mb-4" role="alert">
      <svg class="w-4 h-4 shrink-0 mt-[1px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
      </svg>
      <p class="flex-1">{{ errorMessage || 'Une erreur est survenue lors du chargement des données.' }}</p>
      <button @click="refresh" class="font-semibold underline underline-offset-2">Réessayer</button>
    </div>

    <!-- ================= KPI ================= -->
    <section class="card kpi-board mb-4" aria-label="Indicateurs de la période">
      <template v-if="loading">
        <div v-for="n in 4" :key="'kpi'+n" class="kpi-cell">
          <div class="skeleton h-2.5 w-24"></div>
          <div class="skeleton h-8 w-14 mt-2.5"></div>
          <div class="skeleton h-2.5 w-28 mt-3"></div>
        </div>
      </template>

      <template v-else>
        <button class="kpi-cell kpi-link" @click="goToChanges({ from_date: dateRange.from_date, to_date: dateRange.to_date })">
          <span class="kpi-label">Changements · période</span>
          <span class="kpi-value block">{{ animatedTotals.totalMonth }}</span>
          <span v-if="trend.totalMonth !== null" class="kpi-delta block"
            :class="trend.totalMonth >= 0 ? 'kpi-delta-up' : 'kpi-delta-down'">
            {{ trend.totalMonth >= 0 ? '+' : '−' }}{{ Math.abs(trend.totalMonth) }} % <span class="font-normal" style="color: var(--ink-3)">vs période précédente</span>
          </span>
          <span v-else class="kpi-delta block" style="color: var(--ink-3)">Aucune période de comparaison</span>
        </button>

        <button class="kpi-cell kpi-link" @click="goToChanges({ status: 'pending' })">
          <span class="kpi-label">En attente de validation</span>
          <span class="kpi-value block">{{ animatedTotals.pending }}</span>
          <span class="kpi-delta block" style="color: var(--ink-3)">File d'attente, toutes périodes</span>
        </button>

        <button class="kpi-cell kpi-link" @click="goToChanges({ status: 'approved', from_date: dateRange.from_date, to_date: dateRange.to_date })">
          <span class="kpi-label">Validés · taux {{ approvalRate }} %</span>
          <span class="kpi-value block">{{ animatedTotals.approvedMonth }}</span>
          <span class="block mt-2 h-1 rounded-full overflow-hidden" style="background: var(--surface-3)">
            <span class="block h-full rounded-full transition-[width] duration-300" :style="{ width: approvalRate + '%', background: 'var(--success)' }"></span>
          </span>
        </button>

        <button class="kpi-cell kpi-link text-left" @click="goToTopType" :aria-disabled="!kpis.mostReplaced.type ? 'true' : undefined"
          :class="kpis.mostReplaced.type ? '' : 'cursor-default'">
          <span class="kpi-label">Type le plus remplacé</span>
          <span class="block mt-1 text-[18px] leading-tight font-semibold truncate" style="color: var(--ink)">{{ typeLabel(kpis.mostReplaced.type) || '—' }}</span>
          <span class="kpi-delta block" style="color: var(--ink-3)">{{ kpis.mostReplaced.count || 0 }} remplacement(s) · {{ topTypeShare }} % du total</span>
        </button>
      </template>
    </section>

    <!-- ================= Santé du stock ================= -->
    <section class="card p-5 mb-4">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <div>
          <h2 class="text-[13.5px] font-semibold" style="color: var(--ink)">État du stock</h2>
          <p class="text-[11.5px]" style="color: var(--ink-3)">Temps réel · {{ stock.total }} équipement(s) inventorié(s)</p>
        </div>
        <button @click="goToStock({})" class="text-[12px] font-semibold hover:underline underline-offset-2" style="color: var(--brand)">Ouvrir le stock →</button>
      </div>

      <div v-if="stockSegments.length" class="flex h-2 rounded-full overflow-hidden" style="background: var(--surface-3)" role="img"
        :aria-label="stockSegments.map(s => s.label + ' : ' + s.value).join(', ')">
        <button v-for="s in stockSegments" :key="s.key" class="h-full transition-[filter] hover:brightness-110"
          :style="{ width: s.pct + '%', background: s.color }" :title="s.label + ' : ' + s.value"
          @click="goToStock({ status: s.key })" :aria-label="'Voir ' + s.label"></button>
      </div>
      <p v-else class="text-[11.5px] py-2" style="color: var(--ink-3)">Aucun équipement inventorié pour le moment.</p>

      <div v-if="stockSegments.length" class="mt-3 flex flex-wrap gap-x-5 gap-y-2">
        <button v-for="s in stockSegments" :key="'l-'+s.key" @click="goToStock({ status: s.key })"
          class="inline-flex items-center gap-1.5 text-[11.5px] hover:underline underline-offset-2" style="color: var(--ink-2)">
          <span class="w-2 h-2 rounded-full" :style="{ background: s.color }"></span>
          {{ s.label }}
          <strong class="tnum font-semibold" style="color: var(--ink)">{{ s.value }}</strong>
        </button>
        <button @click="goToStock({})" class="inline-flex items-center gap-1.5 text-[11.5px]" style="color: var(--ink-3)">
          {{ stockAffectationRate }} % affecté
        </button>
      </div>
    </section>

    <!-- ================= Graphique + détail ================= -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
      <section class="card p-5 lg:col-span-2">
        <div class="flex flex-wrap items-start justify-between gap-2 mb-4">
          <div>
            <h2 class="text-[13.5px] font-semibold" style="color: var(--ink)">Répartition par type d'équipement</h2>
            <p class="text-[11.5px]" style="color: var(--ink-3)">{{ chartTotal }} changement(s) sur la période · cliquez sur une barre pour filtrer</p>
          </div>
          <div class="seg" role="group" aria-label="Type de graphique">
            <button type="button" class="seg-item" :aria-pressed="chartType === 'bar' ? 'true' : 'false'" @click="switchChartType('bar')">Barres</button>
            <button type="button" class="seg-item" :aria-pressed="chartType === 'doughnut' ? 'true' : 'false'" @click="switchChartType('doughnut')">Anneau</button>
          </div>
        </div>

        <div v-if="chartLoading" class="h-64 flex flex-col justify-center gap-3 px-2">
          <div v-for="n in 5" :key="n" class="skeleton h-4" :style="{ width: (55 + n * 7) + '%' }"></div>
        </div>
        <div v-else-if="chartLabels.length === 0" class="h-64 flex flex-col items-center justify-center text-center">
          <svg class="w-8 h-8 mb-2" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
          </svg>
          <p class="text-[12.5px]" style="color: var(--ink-3)">Aucun changement sur la période.</p>
          <button @click="goToChanges({})" class="btn btn-secondary btn-sm mt-3">Voir tous les changements</button>
        </div>
        <div v-else class="relative h-64">
          <canvas ref="chartCanvas"></canvas>
        </div>
      </section>

      <section class="card p-5">
        <h2 class="text-[13.5px] font-semibold" style="color: var(--ink)">Détail par type</h2>
        <p class="text-[11.5px] mb-3" style="color: var(--ink-3)">Part de chaque catégorie dans la période</p>

        <div v-if="chartLoading" class="space-y-2.5">
          <div v-for="n in 5" :key="n" class="skeleton h-8"></div>
        </div>
        <p v-else-if="typeBreakdown.length === 0" class="text-[12.5px] text-center py-8" style="color: var(--ink-3)">Aucune donnée sur la période.</p>
        <div v-else class="space-y-0.5">
          <button v-for="row in typeBreakdown" :key="row.label"
            @click="goToChanges({ equipment_type: row.label, from_date: dateRange.from_date, to_date: dateRange.to_date })"
            class="w-full text-left px-2 py-2 -mx-2 rounded-md transition-colors hover:bg-[var(--surface-2)]">
            <span class="flex items-center justify-between gap-2 text-[12.5px]">
              <span class="font-medium truncate" style="color: var(--ink-2)">{{ typeLabel(row.label) }}</span>
              <span class="font-semibold tnum" style="color: var(--ink)">{{ row.value }} <span class="font-normal" style="color: var(--ink-3)">· {{ row.share }} %</span></span>
            </span>
            <span class="block h-1 mt-1.5 rounded-full overflow-hidden" style="background: var(--surface-3)">
              <span class="block h-full rounded-full" :style="{ width: row.share + '%', background: 'var(--brand)' }"></span>
            </span>
          </button>
        </div>
      </section>
    </div>

    <!-- ================= Activité récente ================= -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
      <section class="card">
        <div class="flex items-center justify-between gap-2 px-5 py-3.5 border-b" style="border-color: var(--line)">
          <div>
            <h2 class="text-[13.5px] font-semibold" style="color: var(--ink)">Derniers changements</h2>
            <p class="text-[11.5px]" style="color: var(--ink-3)">Les 5 plus récents, tous statuts</p>
          </div>
          <button @click="goToChanges({})" class="text-[12px] font-semibold hover:underline underline-offset-2" style="color: var(--brand)">Tout voir</button>
        </div>

        <div v-if="loading" class="p-4 space-y-2">
          <div v-for="n in 5" :key="'rc'+n" class="skeleton h-10"></div>
        </div>
        <p v-else-if="recentChanges.length === 0" class="text-[12.5px] text-center py-10" style="color: var(--ink-3)">Aucun changement récent.</p>
        <ul v-else>
          <li v-for="item in recentChanges" :key="item.id">
            <button @click="goToChanges({ search: item.equipment_name })"
              class="w-full flex items-center gap-3 px-5 py-2.5 text-left border-b last:border-b-0 transition-colors hover:bg-[var(--surface-2)]" style="border-color: var(--line)">
              <span class="flex-1 min-w-0">
                <span class="block text-[12.5px] font-medium truncate" style="color: var(--ink)">{{ item.equipment_name }}</span>
                <span class="block text-[11px] leading-snug" style="color: var(--ink-3)">{{ typeLabel(item.equipment_type) }} · {{ item.changed_by }} · {{ formatDate(item.change_date) }}</span>
              </span>
              <span class="badge badge-neutral shrink-0">
                <span class="badge-dot" :style="{ background: statusDot(item.status) }"></span>
                {{ statusLabel(item.status) }}
              </span>
            </button>
          </li>
        </ul>
      </section>

      <section class="card">
        <div class="flex items-center justify-between gap-2 px-5 py-3.5 border-b" style="border-color: var(--line)">
          <div>
            <h2 class="text-[13.5px] font-semibold" style="color: var(--ink)">Derniers mouvements</h2>
            <p class="text-[11.5px]" style="color: var(--ink-3)">Entrées, sorties, transferts, SAV</p>
          </div>
          <button @click="goToStock({})" class="text-[12px] font-semibold hover:underline underline-offset-2" style="color: var(--brand)">Tout voir</button>
        </div>

        <div v-if="loading" class="p-4 space-y-2">
          <div v-for="n in 5" :key="'rm'+n" class="skeleton h-10"></div>
        </div>
        <p v-else-if="recentStockMovements.length === 0" class="text-[12.5px] text-center py-10" style="color: var(--ink-3)">Aucun mouvement récent.</p>
        <ul v-else>
          <li v-for="m in recentStockMovements" :key="m.id">
            <button @click="goToStock({})"
              class="w-full flex items-center gap-3 px-5 py-2.5 text-left border-b last:border-b-0 transition-colors hover:bg-[var(--surface-2)]" style="border-color: var(--line)">
              <span class="badge badge-neutral shrink-0 justify-center uppercase tracking-wide text-[10px]" style="min-width: 84px">{{ movementLabel(m.movement_type) }}</span>
              <span class="flex-1 min-w-0">
                <span class="block text-[12.5px] font-medium truncate" style="color: var(--ink)">{{ m.item?.name || ('Équipement #' + m.item_id) }}</span>
                <span class="block text-[11px] leading-snug" style="color: var(--ink-3)">{{ formatDate(m.movement_date) }} · par {{ m.performed_by || '—' }}</span>
              </span>
              <span class="text-[11.5px] font-semibold tnum shrink-0" style="color: var(--ink-2)">×{{ m.quantity ?? 1 }}</span>
            </button>
          </li>
        </ul>
      </section>
    </div>
  </div>
</template>

<script>
import axios from 'axios';
import { Chart, registerables } from 'chart.js';
import { router } from '@inertiajs/vue3';
Chart.register(...registerables);

export default {
  name: 'Dashboard',

  data() {
    return {
      periods: [
        { value: 'month', label: 'Mois', short: 'Mois' },
        { value: 'lastMonth', label: 'Mois dernier', short: 'M-1' },
        { value: 'quarter', label: 'Trimestre', short: 'Trim.' },
        { value: 'year', label: 'Année', short: 'Année' },
        { value: 'custom', label: 'Personnalisé', short: 'Perso' },
      ],
      selectedPeriod: 'month',
      customFrom: '',
      customTo: '',
      refreshing: false,
      hasError: false,
      errorMessage: '',
      kpis: {
        totalMonth: 0,
        pending: 0,
        approvedMonth: 0,
        mostReplaced: { type: null, count: 0 },
      },
      prevKpis: { totalMonth: 0 },
      animatedTotals: { totalMonth: 0, pending: 0, approvedMonth: 0 },
      animationFrames: {},
      recentChanges: [],
      recentStockMovements: [],
      stock: { total: 0, en_stock: 0, affecte: 0, en_reparation: 0, reforme: 0, perdu: 0 },
      alerts: { warranty_expiring: 0, warranty_expired: 0, low_stock: 0 },
      chartInstance: null,
      chartType: 'bar',
      chartLabels: [],
      chartDataValues: [],
      loading: true,
      chartLoading: true,
      abortController: null,
    };
  },

  computed: {
    dateRange() {
      return this.getDateRange(this.selectedPeriod, this.customFrom, this.customTo);
    },
    trend() {
      const prev = this.prevKpis.totalMonth;
      const curr = this.kpis.totalMonth;
      if (prev === 0 && curr === 0) return { totalMonth: null };
      if (prev === 0) return { totalMonth: 100 };
      return { totalMonth: Math.round(((curr - prev) / prev) * 100) };
    },
    chartTotal() { return (this.chartDataValues || []).reduce((a, b) => a + (Number(b) || 0), 0); },
    approvalRate() {
      const t = this.kpis.totalMonth || 0;
      if (!t) return 0;
      return Math.round(((this.kpis.approvedMonth || 0) / t) * 100);
    },
    topTypeShare() {
      const total = this.chartTotal || 0;
      const top = this.kpis.mostReplaced?.count || 0;
      if (!total) return 0;
      return Math.round((top / total) * 100);
    },
    typeBreakdown() {
      const total = this.chartTotal || 0;
      return (this.chartLabels || []).map((label, i) => {
        const value = Number(this.chartDataValues[i]) || 0;
        return { label, value, share: total ? Math.round((value / total) * 100) : 0 };
      }).sort((a, b) => b.value - a.value).slice(0, 6);
    },
    stockAffectationRate() {
      const t = this.stock.total || 0;
      if (!t) return 0;
      return Math.round(((this.stock.affecte || 0) / t) * 100);
    },
    stockSegments() {
      const total = this.stock.total || 0;
      const defs = [
        { key: 'en_stock', label: 'Disponible', color: 'var(--success)' },
        { key: 'affecte', label: 'Affecté', color: 'var(--brand)' },
        { key: 'en_reparation', label: 'Réparation', color: 'var(--warning)' },
        { key: 'reforme', label: 'Réformé', color: 'var(--ink-3)' },
        { key: 'perdu', label: 'Perdu', color: 'var(--danger)' },
      ];
      return defs.map((d) => {
        const value = this.stock[d.key] || 0;
        return { ...d, value, pct: total ? (value / total) * 100 : 0 };
      }).filter((d) => d.value > 0);
    },
    alertsCount() {
      return (this.alerts.warranty_expired || 0) + (this.alerts.warranty_expiring || 0) + (this.alerts.low_stock || 0);
    },
    activeAlerts() {
      return [this.alerts.warranty_expired, this.alerts.warranty_expiring, this.alerts.low_stock]
        .filter((value) => (value || 0) > 0).length;
    },
    rangeLabel() {
      const fmt = (iso) => {
        if (!iso) return '';
        const d = new Date(iso + 'T00:00:00');
        return d.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' });
      };
      return fmt(this.dateRange.from_date) + ' → ' + fmt(this.dateRange.to_date);
    },
  },

  watch: {
    'kpis.totalMonth'(val) { this.animateCounter('totalMonth', val); },
    'kpis.pending'(val) { this.animateCounter('pending', val); },
    'kpis.approvedMonth'(val) { this.animateCounter('approvedMonth', val); },
  },

  async mounted() {
    this._onTheme = () => this.renderChart();
    window.addEventListener('theme-changed', this._onTheme);
    await this.loadAll();
  },

  beforeUnmount() {
    this.cancelPending();
    window.removeEventListener('theme-changed', this._onTheme);
    if (this.chartInstance) this.chartInstance.destroy();
    Object.values(this.animationFrames || {}).forEach((id) => { if (id) cancelAnimationFrame(id); });
  },

  methods: {
    getDateRange(period, customFrom, customTo) {
      const now = new Date();
      let from, to;
      switch (period) {
        case 'month':
          from = new Date(now.getFullYear(), now.getMonth(), 1);
          to = new Date(now.getFullYear(), now.getMonth() + 1, 0);
          break;
        case 'lastMonth':
          from = new Date(now.getFullYear(), now.getMonth() - 1, 1);
          to = new Date(now.getFullYear(), now.getMonth(), 0);
          break;
        case 'quarter': {
          const q = Math.floor(now.getMonth() / 3);
          from = new Date(now.getFullYear(), q * 3, 1);
          to = new Date(now.getFullYear(), q * 3 + 3, 0);
          break;
        }
        case 'year':
          from = new Date(now.getFullYear(), 0, 1);
          to = new Date(now.getFullYear(), 11, 31);
          break;
        case 'custom':
          from = customFrom ? new Date(customFrom + 'T00:00:00') : new Date(now.getFullYear(), now.getMonth(), 1);
          to = customTo ? new Date(customTo + 'T00:00:00') : new Date(now.getFullYear(), now.getMonth() + 1, 0);
          break;
        default:
          from = new Date(now.getFullYear(), now.getMonth(), 1);
          to = new Date(now.getFullYear(), now.getMonth() + 1, 0);
      }
      return {
        from_date: from.toISOString().slice(0, 10),
        to_date: to.toISOString().slice(0, 10),
      };
    },

    getPrevDateRange(current) {
      const from = new Date(current.from_date + 'T00:00:00');
      const to = new Date(current.to_date + 'T00:00:00');
      const duration = to.getTime() - from.getTime();
      const prevTo = new Date(from.getTime() - 86400000);
      const prevFrom = new Date(prevTo.getTime() - duration);
      return {
        from_date: prevFrom.toISOString().slice(0, 10),
        to_date: prevTo.toISOString().slice(0, 10),
      };
    },

    setPeriod(period) {
      if (this.selectedPeriod === period) return;
      this.selectedPeriod = period;
      this.refresh();
    },

    cancelPending() {
      if (this.abortController) this.abortController.abort();
    },

    async refresh() {
      if (this.refreshing) return;
      this.refreshing = true;
      this.hasError = false;
      this.errorMessage = '';
      await this.loadAll();
      this.refreshing = false;
    },

    async loadAll() {
      this.cancelPending();
      this.abortController = new AbortController();
      const signal = this.abortController.signal;

      this.loading = true;
      this.chartLoading = true;

      try {
        const range = this.dateRange;
        const prevRange = this.getPrevDateRange(range);

        const res = await axios.get('/api/dashboard/stats', {
          signal,
          params: {
            from_date: range.from_date,
            to_date: range.to_date,
            prev_from_date: prevRange.from_date,
            prev_to_date: prevRange.to_date,
          },
        });

        const d = res.data.data;

        this.kpis.totalMonth = d.total;
        this.kpis.pending = d.pending;
        this.kpis.approvedMonth = d.approved;
        this.kpis.mostReplaced = d.most_replaced || { type: null, count: 0 };
        this.prevKpis.totalMonth = d.prev_total;
        this.recentChanges = d.recent_changes || [];
        this.stock = d.stock || this.stock;
        this.alerts = d.alerts || this.alerts;
        this.recentStockMovements = d.recent_movements || [];

        this.chartLabels = d.chart_labels;
        this.chartDataValues = d.chart_values;

        this.hasError = false;
        this.loading = false;
        this.chartLoading = false;

        await this.$nextTick();
        this.renderChart();
      } catch (error) {
        if (axios.isCancel(error)) return;
        console.error('Erreur chargement dashboard:', error);
        this.hasError = true;
        this.errorMessage = 'Impossible de charger les données du tableau de bord.';
        this.loading = false;
        this.chartLoading = false;
      }
    },

    renderChart() {
      if (this.chartInstance) {
        this.chartInstance.destroy();
        this.chartInstance = null;
      }

      const ctx = this.$refs.chartCanvas?.getContext('2d');
      if (!ctx || this.chartLabels.length === 0) return;

      const colors = this.getChartColors();
      const isDark = document.documentElement.classList.contains('dark');
      const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

      const config = {
        type: this.chartType,
        data: {
          labels: this.chartLabels.map((label) => this.typeLabel(label)),
          datasets: [{
            label: 'Nombre de changements',
            data: this.chartDataValues,
            backgroundColor: this.chartType === 'bar'
              ? colors.brand
              : colors.bars.slice(0, this.chartLabels.length),
            borderRadius: this.chartType === 'bar' ? 4 : 0,
            borderWidth: this.chartType === 'doughnut' ? 2 : 0,
            borderColor: isDark ? '#101827' : '#FFFFFF',
            maxBarThickness: 44,
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: { duration: reduceMotion ? 0 : 260, easing: 'easeOutQuart' },
          cutout: this.chartType === 'doughnut' ? '58%' : undefined,
          onClick: (event, elements) => {
            if (elements.length > 0) {
              const index = elements[0].index;
              const label = this.chartLabels[index];
              const range = this.dateRange;
              router.visit('/changements', {
                data: { equipment_type: label, from_date: range.from_date, to_date: range.to_date },
              });
            }
          },
          layout: { padding: { bottom: 2 } },
          plugins: {
            legend: this.chartType === 'doughnut' ? {
              position: 'bottom',
              labels: { usePointStyle: true, boxWidth: 8, padding: 14, color: colors.ticks, font: { size: 11, family: 'Inter' } },
            } : { display: false },
            tooltip: {
              backgroundColor: isDark ? 'rgba(16,24,39,.96)' : 'rgba(255,255,255,.98)',
              titleColor: isDark ? '#F1F5F9' : '#0F172A',
              bodyColor: isDark ? '#94A3B8' : '#475569',
              borderColor: isDark ? '#1E293B' : '#E3E7EE',
              borderWidth: 1,
              padding: 10,
              cornerRadius: 8,
              displayColors: false,
              callbacks: {
                label: (context) => {
                  const total = context.dataset.data.reduce((a, b) => a + b, 0);
                  const pct = total > 0 ? ((context.parsed / total) * 100).toFixed(1) : 0;
                  return `${context.parsed} changement(s) · ${pct} %`;
                },
              },
            },
          },
          scales: this.chartType === 'bar' ? {
            x: {
              ticks: {
                color: colors.ticks,
                font: { size: 11, family: 'Inter' },
                autoSkip: false,
                maxRotation: 40,
                callback: function (value) {
                  const label = this.getLabelForValue(value);
                  return label.length > 14 ? label.slice(0, 13) + '…' : label;
                },
              },
              grid: { display: false },
              border: { color: colors.grid },
            },
            y: {
              beginAtZero: true,
              ticks: { stepSize: 1, color: colors.ticks, font: { size: 11, family: 'Inter' } },
              grid: { color: colors.grid },
              border: { display: false },
            },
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

    goToChanges(params) {
      router.visit('/changements', { data: params });
    },
    goToTopType() {
      const t = this.kpis.mostReplaced?.type;
      if (!t) return;
      this.goToChanges({ equipment_type: t, from_date: this.dateRange.from_date, to_date: this.dateRange.to_date });
    },
    goToStock(params) {
      const q = new URLSearchParams(params || {}).toString();
      router.visit('/stock/items' + (q ? '?' + q : ''));
    },

    animateCounter(key, target) {
      // Un timer par compteur : un timer partagé annule les animations en chaîne.
      if (this.animationFrames[key]) cancelAnimationFrame(this.animationFrames[key]);
      const start = this.animatedTotals[key] || 0;
      if (start === target) {
        this.animatedTotals[key] = target;
        return;
      }
      const duration = 280;
      const startTime = performance.now();
      const easeOutCubic = (t) => 1 - Math.pow(1 - t, 3);

      const step = (currentTime) => {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        this.animatedTotals[key] = Math.round(start + (target - start) * easeOutCubic(progress));
        if (progress < 1) {
          this.animationFrames[key] = requestAnimationFrame(step);
        } else {
          this.animationFrames[key] = null;
        }
      };

      this.animationFrames[key] = requestAnimationFrame(step);
    },

    getChartColors() {
      const isDark = document.documentElement.classList.contains('dark');
      return {
        brand: isDark ? '#3b82f6' : '#1d4ed8',
        grid: isDark ? 'rgba(255,255,255,0.07)' : 'rgba(15,23,42,0.07)',
        ticks: isDark ? '#94a3b8' : '#64748b',
        // Palette restreinte pour l'anneau : bleu dominant, puis accents sobres.
        bars: isDark
          ? ['#3b82f6', '#38bdf8', '#34d399', '#fbbf24', '#f87171', '#94a3b8', '#60a5fa', '#2dd4bf']
          : ['#1d4ed8', '#0ea5e9', '#047857', '#b45309', '#b91c1c', '#64748b', '#3b82f6', '#0d9488'],
      };
    },

    formatDate(date) {
      if (!date) return '—';
      const d = new Date(date);
      return d.toLocaleDateString('fr-FR', {
        day: '2-digit', month: '2-digit', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
      });
    },

    statusDot(status) {
      return { pending: 'var(--warning)', approved: 'var(--success)', rejected: 'var(--danger)' }[status] || 'var(--ink-3)';
    },

    statusLabel(status) {
      return { pending: 'En attente', approved: 'Approuvé', rejected: 'Rejeté' }[status] || status;
    },

    typeLabel(value) {
      if (!value) return '';
      const s = String(value);
      return s.charAt(0).toUpperCase() + s.slice(1);
    },

    movementLabel(type) {
      return {
        entree: 'Entrée', sortie: 'Sortie', retour: 'Retour', transfert: 'Transfert',
        affectation: 'Affectation', reparation: 'SAV', retour_reparation: 'Retour SAV',
        reforme: 'Réforme', perte: 'Perte',
      }[type] || this.typeLabel(type);
    },
  },
};
</script>
