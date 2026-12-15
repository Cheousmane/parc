<template>
  <div class="dash-page">
    <!-- ================= ZONE A — En-tête ================= -->
    <header class="dash-head">
      <div class="min-w-0">
        <p class="dash-overline">Pilotage</p>
        <h1 class="dash-title">Vue générale</h1>
        <p class="dash-subtitle">Gestion du patrimoine informatique — Callme Mali</p>
      </div>
      <div class="dash-head-actions">
        <span class="dash-updated" :title="lastUpdated ? formatDateTime(lastUpdated.toISOString()) : ''">
          <span class="dash-updated-dot" aria-hidden="true"></span>
          {{ lastUpdated ? 'Actualisé ' + formatTime(lastUpdated.toISOString()) : 'Chargement…' }}
        </span>
        <BaseButton
          variant="secondary"
          size="sm"
          :disabled="!data || loading"
          @click="exportCsv"
          title="Exporter les indicateurs affichés au format CSV"
        >
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
          </svg>
          Exporter
        </BaseButton>
        <BaseButton
          variant="secondary"
          size="sm"
          :loading="refreshing"
          aria-label="Actualiser les données du tableau de bord"
          @click="refresh"
        >
          <svg v-if="!refreshing" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
          </svg>
          Actualiser
        </BaseButton>
      </div>
    </header>

    <!-- ================= Filtres ================= -->
    <section class="card dash-filterbar" aria-label="Filtres du tableau de bord">
      <div class="dash-period">
        <span class="field-label">Période</span>
        <div class="dash-period-scroll">
          <div class="seg" role="group" aria-label="Période d'analyse">
            <button
              v-for="p in periods"
              :key="p.value"
              type="button"
              class="seg-item"
              :aria-pressed="selectedPeriod === p.value ? 'true' : 'false'"
              @click="setPeriod(p.value)"
            >
              <span class="hidden sm:inline">{{ p.label }}</span>
              <span class="sm:hidden">{{ p.short }}</span>
            </button>
          </div>
        </div>
      </div>

      <template v-if="selectedPeriod === 'custom'">
        <BaseDatePicker
          label="Du"
          :modelValue="customFrom"
          :max="customTo || undefined"
          @update:modelValue="onCustomFrom"
        />
        <BaseDatePicker
          label="Au"
          :modelValue="customTo"
          :min="customFrom || undefined"
          @update:modelValue="onCustomTo"
        />
      </template>

      <BaseSelect
        label="Département / service"
        :modelValue="filters.department_id"
        :options="departmentOptions"
        @update:modelValue="onFilterChange('department_id', $event)"
      />
      <BaseSelect
        label="Catégorie"
        :modelValue="filters.category_id"
        :options="categoryOptions"
        @update:modelValue="onFilterChange('category_id', $event)"
      />
      <BaseSelect
        label="État"
        :modelValue="filters.status"
        :options="statusOptions"
        @update:modelValue="onFilterChange('status', $event)"
      />
    </section>

    <BaseAlert
      v-if="error"
      variant="danger"
      :title="errorMessage || 'Impossible de charger les données du tableau de bord.'"
    >
      <template #action>
        <BaseButton variant="secondary" size="sm" @click="refresh">Réessayer</BaseButton>
      </template>
    </BaseAlert>

    <!-- ================= ZONE B — KPI principaux ================= -->
    <section class="dash-kpi-grid" aria-label="Indicateurs clés du parc">
      <template v-if="loading && !data">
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
          :is="kpi.link ? 'button' : 'div'"
          v-for="kpi in kpiCards"
          :key="kpi.key"
          type="button"
          class="card dash-kpi-card"
          :class="{ clickable: !!kpi.link }"
          :style="{ cursor: kpi.link ? 'pointer' : 'default' }"
          :aria-label="kpi.link ? `${kpi.label} : ${formatNumber(kpi.value)} — voir le détail` : undefined"
          @click="kpi.link && goTo(kpi.link)"
        >
          <div class="dash-kpi-top">
            <div class="min-w-0">
              <p class="dash-kpi-label">{{ kpi.label }}</p>
              <p class="dash-kpi-value mt-1.5">
                <AnimatedNumber :value="kpi.value" :duration="650" :delay="kpi.delay || 0" />
              </p>
            </div>
            <span class="dash-kpi-icon" :style="{ background: kpi.iconBg, color: kpi.iconColor }" aria-hidden="true">
              <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" :d="kpi.icon" />
              </svg>
            </span>
          </div>

          <div class="dash-kpi-bar" aria-hidden="true">
            <span :style="{ width: Math.min(100, Math.max(0, kpi.pct)) + '%', background: kpi.barColor }"></span>
          </div>

          <div class="dash-kpi-foot">
            <span><strong class="dash-kpi-share tnum">{{ kpi.pct }} %</strong> {{ kpi.footLabel }}</span>
            <span class="truncate" :title="kpi.source">{{ kpi.source }}</span>
          </div>
        </component>
      </template>
    </section>

    <!-- ================= ZONE C — Analyse du parc ================= -->
    <section aria-label="Analyse du parc">
      <div class="dash-grid-3">
        <article class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Répartition par état</h2>
              <p class="dash-panel-sub">Parc actif en temps réel · {{ formatNumber(kpis.total) }} unité(s)</p>
            </div>
            <BaseBadge variant="brand">{{ formatNumber(kpis.total) }} actifs</BaseBadge>
          </header>
          <div class="dash-panel-body">
            <div v-if="loading && !data" class="dash-chart-box sm flex items-center justify-center">
              <BaseSkeleton width="140px" height="140px" rounded="50%" />
            </div>
            <AssetStatusChart v-else :items="assetDistribution" />

            <div class="dash-rate-list mt-4">
              <div class="dash-rate-row">
                <div class="dash-rate-line">
                  <span>Taux de disponibilité</span>
                  <strong>{{ kpis.availability_rate }} %</strong>
                </div>
                <div class="dash-rate-track" role="img" :aria-label="`Taux de disponibilité ${kpis.availability_rate} %`">
                  <span :style="{ width: rateWidth(kpis.availability_rate), background: 'var(--success)' }"></span>
                </div>
              </div>
              <div class="dash-rate-row">
                <div class="dash-rate-line">
                  <span>Taux d'affectation</span>
                  <strong>{{ kpis.assignment_rate }} %</strong>
                </div>
                <div class="dash-rate-track" role="img" :aria-label="`Taux d'affectation ${kpis.assignment_rate} %`">
                  <span :style="{ width: rateWidth(kpis.assignment_rate), background: 'var(--brand-2)' }"></span>
                </div>
              </div>
            </div>
          </div>
        </article>

        <article class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Répartition par catégorie</h2>
              <p class="dash-panel-sub">Unités actives par référentiel catégorie</p>
            </div>
          </header>
          <div class="dash-panel-body">
            <div v-if="loading && !data" class="dash-chart-box flex items-center justify-center">
              <BaseSkeleton width="100%" height="180px" />
            </div>
            <template v-else>
              <CategoryChart :items="categoryDistribution" />
              <div v-if="categoryDistribution.length" class="dash-breakdown mt-3">
                <button
                  v-for="row in categoryDistribution.slice(0, 5)"
                  :key="row.category_id"
                  type="button"
                  class="dash-breakdown-row"
                  @click="goToStock({ category_id: row.category_id })"
                >
                  <span class="dash-breakdown-line">
                    <span class="dash-breakdown-name">{{ row.name }}</span>
                    <span class="dash-breakdown-val">{{ formatNumber(row.value) }}</span>
                    <span class="dash-breakdown-pct">{{ shareOfTotal(row.value, categoryTotal) }} %</span>
                  </span>
                  <span class="dash-mini-bar">
                    <span :style="{ width: shareOfTotal(row.value, categoryTotal) + '%', background: 'var(--brand-2)' }"></span>
                  </span>
                </button>
              </div>
            </template>
          </div>
        </article>

        <article class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Répartition par département</h2>
              <p class="dash-panel-sub">Unités actives par localisation / service</p>
            </div>
          </header>
          <div class="dash-panel-body">
            <div v-if="loading && !data" class="dash-chart-box flex items-center justify-center">
              <BaseSkeleton width="100%" height="180px" />
            </div>
            <template v-else>
              <DepartmentChart :items="departmentDistribution" />
              <div v-if="departmentDistribution.length" class="dash-activity-chips mt-3">
                <button
                  v-for="row in departmentDistribution.slice(0, 5)"
                  :key="row.location_id ?? 'none'"
                  type="button"
                  class="dash-chip"
                  @click="row.location_id ? goToStock({ location_id: row.location_id }) : goToStock({})"
                >
                  {{ row.name }}
                  <strong class="tnum" style="color: var(--ink)">{{ formatNumber(row.value) }}</strong>
                </button>
              </div>
            </template>
          </div>
        </article>
      </div>
    </section>

    <!-- ================= ZONE D — Activité ================= -->
    <section aria-label="Activité">
      <div class="dash-grid-2 dash-grid-activity">
        <article class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Évolution des mouvements</h2>
              <p class="dash-panel-sub">
                {{ movementGranularityLabel }} · {{ rangeLabel }}
              </p>
            </div>
            <div class="dash-activity-chips">
              <span class="dash-chip" style="color: var(--success)">Entrées <strong class="tnum">{{ formatNumber(movementTotals.entree) }}</strong></span>
              <span class="dash-chip" style="color: var(--danger)">Sorties <strong class="tnum">{{ formatNumber(movementTotals.sortie) }}</strong></span>
              <span class="dash-chip" style="color: var(--info)">Retours <strong class="tnum">{{ formatNumber(movementTotals.retour) }}</strong></span>
              <span class="dash-chip" style="color: var(--warning)">Transferts <strong class="tnum">{{ formatNumber(movementTotals.transfert) }}</strong></span>
            </div>
          </header>
          <div class="dash-panel-body">
            <div v-if="loading && !data" class="dash-chart-box tall flex items-end gap-2">
              <BaseSkeleton v-for="n in 8" :key="n" width="100%" :height="(30 + n * 8) + 'px'" />
            </div>
            <MovementChart v-else :data="movementEvolution" />
          </div>
        </article>

        <article class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Changements matériels</h2>
              <p class="dash-panel-sub">Activité sur la période sélectionnée</p>
            </div>
            <BaseButton variant="ghost" size="sm" @click="goToChanges({ from_date: dateRange.from_date, to_date: dateRange.to_date })">
              Tout voir
            </BaseButton>
          </header>
          <div class="dash-panel-body">
            <div class="dash-kpi-grid" style="grid-template-columns: repeat(auto-fit, minmax(min(100%, 120px), 1fr)); gap: .6rem;">
              <div class="rounded-xl border p-3" style="border-color: var(--line); background: var(--surface-2)">
                <p class="text-[11px] font-semibold" style="color: var(--ink-3)">Changements</p>
                <p class="mt-1 text-[22px] font-bold tnum" style="color: var(--ink)">{{ formatNumber(changeActivity.total) }}</p>
                <p v-if="changeTrend !== null" class="text-[11px] font-semibold mt-1" :style="{ color: changeTrend >= 0 ? 'var(--success)' : 'var(--danger)' }">
                  {{ changeTrend >= 0 ? '+' : '' }}{{ changeTrend }} % vs période précédente
                </p>
                <p v-else class="text-[11px] mt-1" style="color: var(--ink-3)">Aucune comparaison</p>
              </div>
              <div class="rounded-xl border p-3" style="border-color: var(--line); background: var(--surface-2)">
                <p class="text-[11px] font-semibold" style="color: var(--ink-3)">Validés</p>
                <p class="mt-1 text-[22px] font-bold tnum" style="color: var(--success)">{{ formatNumber(changeActivity.approved) }}</p>
                <p class="text-[11px] mt-1" style="color: var(--ink-3)">Taux {{ approvalRate }} %</p>
              </div>
              <div class="rounded-xl border p-3" style="border-color: var(--line); background: var(--surface-2)">
                <p class="text-[11px] font-semibold" style="color: var(--ink-3)">En attente</p>
                <p class="mt-1 text-[22px] font-bold tnum" style="color: var(--warning)">{{ formatNumber(changeActivity.pending_total) }}</p>
                <p class="text-[11px] mt-1" style="color: var(--ink-3)">Toutes périodes</p>
              </div>
              <div class="rounded-xl border p-3" style="border-color: var(--line); background: var(--surface-2)">
                <p class="text-[11px] font-semibold" style="color: var(--ink-3)">Type le plus remplacé</p>
                <p class="mt-1 text-[15px] font-bold truncate" style="color: var(--ink)" :title="typeLabel(changeActivity.most_replaced?.type) || '—'">
                  {{ typeLabel(changeActivity.most_replaced?.type) || '—' }}
                </p>
                <p class="text-[11px] mt-1" style="color: var(--ink-3)">{{ changeActivity.most_replaced?.count || 0 }} remplacement(s)</p>
              </div>
            </div>

            <div class="mt-4">
              <ChangeActivityChart :labels="changeActivity.labels || []" :values="changeActivity.values || []" />
            </div>
          </div>
        </article>
      </div>
    </section>

    <!-- ================= ZONE E — Alertes et activités ================= -->
    <section aria-label="Alertes et activités">
      <div class="dash-alert-grid mb-4">
        <button
          v-for="alert in alertCards"
          :key="alert.key"
          type="button"
          class="dash-alert-card"
          :style="alert.count > 0 ? {} : { opacity: .72 }"
          @click="alert.action"
        >
          <span class="dash-alert-icon" :style="{ background: alert.bg, color: alert.color }" aria-hidden="true">
            <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" :d="alert.icon" />
            </svg>
          </span>
          <span class="min-w-0">
            <span class="dash-alert-title block">{{ formatNumber(alert.count) }} · {{ alert.label }}</span>
            <span class="dash-alert-desc block">{{ alert.desc }}</span>
          </span>
        </button>
      </div>

      <article class="card dash-panel mb-4 dash-tabs-anchor">
        <header class="dash-panel-head">
          <div>
            <h2 class="dash-panel-title">Alertes détaillées</h2>
            <p class="dash-panel-sub">Cliquez sur une ligne pour ouvrir l'enregistrement concerné</p>
          </div>
        </header>
        <div class="px-4 pt-2">
          <BaseTabs v-model="activeAlertTab" :tabs="alertTabItems" />
        </div>
        <div class="dash-panel-body" style="padding-top: .5rem;">
          <div v-if="loading && !data" class="space-y-2">
            <BaseSkeleton v-for="n in 3" :key="n" height="40px" />
          </div>
          <BaseEmptyState
            v-else-if="!currentAlertRows.length"
            title="Aucun élément pour cette alerte"
            description="Les données sont à jour pour le périmètre sélectionné."
          />
          <div v-else class="dash-feed -mx-3">
            <button
              v-for="row in currentAlertRows"
              :key="`${activeAlertTab}-${row.id}`"
              type="button"
              class="dash-feed-item"
              @click="openAlertRow(row)"
            >
              <span class="dash-feed-main">
                <span class="dash-feed-title">{{ alertRowTitle(row) }}</span>
                <span class="dash-feed-sub">{{ alertRowSubtitle(row) }}</span>
              </span>
              <span class="text-[11.5px] font-semibold shrink-0" style="color: var(--brand)">Ouvrir →</span>
            </button>
          </div>
        </div>
      </article>

      <div class="dash-grid-3">
        <article class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Derniers mouvements</h2>
              <p class="dash-panel-sub">Entrées, sorties, retours, transferts</p>
            </div>
            <BaseButton variant="ghost" size="sm" @click="goTo('/stock/mouvements')">Tout voir</BaseButton>
          </header>
          <div v-if="loading && !data" class="p-4 space-y-2">
            <BaseSkeleton v-for="n in 4" :key="n" height="38px" />
          </div>
          <BaseEmptyState v-else-if="!recentMovements.length" title="Aucun mouvement récent" />
          <div v-else class="dash-feed">
            <button v-for="m in recentMovements" :key="m.id" type="button" class="dash-feed-item" @click="goTo('/stock/mouvements')">
              <BaseBadge :variant="movementVariant(m.movement_type)" class="uppercase tracking-wide text-[10px] shrink-0 justify-center" style="min-width: 78px">
                {{ movementLabel(m.movement_type) }}
              </BaseBadge>
              <span class="dash-feed-main">
                <span class="dash-feed-title">{{ m.item_name || ('Équipement #' + m.item_id) }}</span>
                <span class="dash-feed-sub">{{ formatDateTime(m.movement_date) }} · par {{ m.performed_by || '—' }}</span>
              </span>
              <span class="text-[12px] font-bold tnum shrink-0" style="color: var(--ink-2)">{{ m.quantity }}</span>
            </button>
          </div>
        </article>

        <article class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Dernières activités</h2>
              <p class="dash-panel-sub">Journal d'audit des opérations</p>
            </div>
            <BaseButton variant="ghost" size="sm" @click="goTo('/stock/audit')">Journal</BaseButton>
          </header>
          <div v-if="loading && !data" class="p-4 space-y-2">
            <BaseSkeleton v-for="n in 4" :key="n" height="38px" />
          </div>
          <BaseEmptyState v-else-if="!recentActivities.length" title="Aucune activité enregistrée" />
          <div v-else class="dash-feed">
            <button
              v-for="activity in recentActivities"
              :key="activity.id"
              type="button"
              class="dash-feed-item"
              @click="goTo(activity.target || '/stock/audit')"
            >
              <BaseBadge :variant="activityVariant(activity.event)" class="shrink-0">{{ activityLabel(activity.event) }}</BaseBadge>
              <span class="dash-feed-main">
                <span class="dash-feed-title">{{ activity.auditable_type }} #{{ activity.auditable_id }}</span>
                <span class="dash-feed-sub">{{ formatDateTime(activity.created_at) }} · {{ activity.performed_by }}</span>
              </span>
            </button>
          </div>
        </article>

        <article class="card dash-panel">
          <header class="dash-panel-head">
            <div>
              <h2 class="dash-panel-title">Derniers changements</h2>
              <p class="dash-panel-sub">Les 5 plus récents, tous statuts</p>
            </div>
            <BaseButton variant="ghost" size="sm" @click="goToChanges({})">Tout voir</BaseButton>
          </header>
          <div v-if="loading && !data" class="p-4 space-y-2">
            <BaseSkeleton v-for="n in 4" :key="n" height="38px" />
          </div>
          <BaseEmptyState v-else-if="!recentChanges.length" title="Aucun changement récent" />
          <div v-else class="dash-feed">
            <button
              v-for="item in recentChanges"
              :key="item.id"
              type="button"
              class="dash-feed-item"
              @click="goToChanges({ search: item.equipment_name })"
            >
              <span class="dash-feed-main">
                <span class="dash-feed-title">{{ item.equipment_name }}</span>
                <span class="dash-feed-sub">{{ typeLabel(item.equipment_type) }} · {{ item.changed_by }} · {{ formatDate(item.change_date) }}</span>
              </span>
              <BaseBadge :variant="changeStatusVariant(item.status)" dot>{{ statusLabel(item.status) }}</BaseBadge>
            </button>
          </div>
        </article>
      </div>
    </section>
  </div>
</template>

<script>
import axios from 'axios';
import { router } from '@inertiajs/vue3';
import BaseButton from './ui/BaseButton.vue';
import AnimatedNumber from './ui/AnimatedNumber.vue';
import BaseBadge from './ui/BaseBadge.vue';
import BaseSelect from './ui/BaseSelect.vue';
import BaseDatePicker from './ui/BaseDatePicker.vue';
import BaseAlert from './ui/BaseAlert.vue';
import BaseSkeleton from './ui/BaseSkeleton.vue';
import BaseEmptyState from './ui/BaseEmptyState.vue';
import BaseTabs from './ui/BaseTabs.vue';
import AssetStatusChart from './charts/AssetStatusChart.vue';
import MovementChart from './charts/MovementChart.vue';
import CategoryChart from './charts/CategoryChart.vue';
import DepartmentChart from './charts/DepartmentChart.vue';
import ChangeActivityChart from './charts/ChangeActivityChart.vue';

export default {
  name: 'Dashboard',
  components: {
    AnimatedNumber,
    BaseButton,
    BaseBadge,
    BaseSelect,
    BaseDatePicker,
    BaseAlert,
    BaseSkeleton,
    BaseEmptyState,
    BaseTabs,
    AssetStatusChart,
    MovementChart,
    CategoryChart,
    DepartmentChart,
    ChangeActivityChart,
  },

  data() {
    return {
      periods: [
        { value: 'today', label: "Aujourd'hui", short: 'Jour' },
        { value: 'week', label: 'Cette semaine', short: 'Sem.' },
        { value: 'month', label: 'Ce mois', short: 'Mois' },
        { value: 'quarter', label: 'Ce trimestre', short: 'Trim.' },
        { value: 'year', label: 'Cette année', short: 'Année' },
        { value: 'custom', label: 'Personnalisée', short: 'Perso' },
      ],
      selectedPeriod: 'month',
      customFrom: '',
      customTo: '',
      filters: {
        department_id: '',
        category_id: '',
        status: '',
      },
      data: null,
      loading: true,
      refreshing: false,
      error: false,
      errorMessage: '',
      lastUpdated: null,
      activeAlertTab: 'low_stock',
      abortController: null,
      debounceTimer: null,
    };
  },

  computed: {
    dateRange() {
      return this.getDateRange();
    },

    previousRange() {
      const current = this.dateRange;
      const from = new Date(current.from_date + 'T00:00:00');
      const to = new Date(current.to_date + 'T00:00:00');
      const duration = to.getTime() - from.getTime();
      const prevTo = new Date(from.getTime() - 86400000);
      const prevFrom = new Date(prevTo.getTime() - duration);
      return {
        from_date: this.toIso(prevFrom),
        to_date: this.toIso(prevTo),
      };
    },

    rangeLabel() {
      const fmt = (iso) => {
        if (!iso) return '';
        const d = new Date(iso + 'T00:00:00');
        return d.toLocaleDateString('fr-FR', { day: '2-digit', month: 'short', year: 'numeric' });
      };
      const r = this.data?.meta?.period || this.dateRange;
      return `${fmt(r.from_date)} → ${fmt(r.to_date)}`;
    },

    kpis() {
      return this.data?.kpis || {
        total: 0, available: 0, assigned: 0, maintenance: 0,
        availability_rate: 0, assignment_rate: 0, maintenance_rate: 0,
        source: 'Parc actif · temps réel',
      };
    },

    kpiCards() {
      const source = this.kpis.source || 'Parc actif · temps réel';
      return [
        {
          key: 'total',
          label: 'Total équipements',
          value: this.kpis.total,
          pct: this.kpis.total > 0 ? 100 : 0,
          footLabel: 'du parc actif',
          barColor: 'var(--brand-2)',
          color: 'var(--brand)',
          iconColor: 'var(--brand)',
          iconBg: 'var(--brand-soft)',
          icon: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
          source,
          link: '/stock/items',
        },
        {
          key: 'available',
          label: 'Disponibles',
          delay: 60,
          value: this.kpis.available,
          pct: this.kpis.availability_rate,
          footLabel: 'du parc · disponibles',
          barColor: 'var(--success)',
          color: 'var(--success)',
          iconColor: 'var(--success)',
          iconBg: 'var(--success-soft)',
          icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
          source,
          link: '/stock/items?status=en_stock',
        },
        {
          key: 'assigned',
          label: 'Affectés',
          value: this.kpis.assigned,
          pct: this.kpis.assignment_rate,
          footLabel: 'du parc · affectés',
          barColor: 'var(--brand-2)',
          color: 'var(--brand-2)',
          iconColor: 'var(--brand-2)',
          iconBg: 'var(--brand-soft)',
          icon: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
          source,
          link: '/stock/items?status=affecte',
        },
        {
          key: 'maintenance',
          label: 'En maintenance',
          delay: 180,
          value: this.kpis.maintenance,
          pct: this.kpis.maintenance_rate,
          footLabel: 'du parc · en maintenance',
          barColor: 'var(--warning)',
          color: 'var(--warning)',
          iconColor: 'var(--warning)',
          iconBg: 'var(--warning-soft)',
          icon: 'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085',
          source,
          link: '/stock/items?status=en_reparation',
        },
      ];
    },

    assetDistribution() { return this.data?.asset_distribution || []; },
    categoryDistribution() { return this.data?.category_distribution || []; },
    departmentDistribution() { return this.data?.department_distribution || []; },
    categoryTotal() {
      return this.categoryDistribution.reduce((sum, row) => sum + (Number(row.value) || 0), 0);
    },

    movementEvolution() { return this.data?.movement_evolution || { labels: [], datasets: {}, totals: {} }; },
    movementTotals() {
      return this.movementEvolution.totals || { entree: 0, sortie: 0, retour: 0, transfert: 0 };
    },
    movementGranularityLabel() {
      return this.movementEvolution.granularity === 'day' ? 'Par jour' : 'Par mois';
    },

    changeActivity() {
      return this.data?.change_activity || {
        total: 0, approved: 0, rejected: 0, pending_in_period: 0, pending_total: 0,
        prev_total: 0, labels: [], values: [], most_replaced: { type: null, count: 0 }, recent_changes: [],
      };
    },
    changeTrend() {
      const prev = this.changeActivity.prev_total || 0;
      const curr = this.changeActivity.total || 0;
      if (prev === 0 && curr === 0) return null;
      if (prev === 0) return 100;
      return Math.round(((curr - prev) / prev) * 100);
    },
    approvalRate() {
      const total = this.changeActivity.total || 0;
      if (!total) return 0;
      return Math.round(((this.changeActivity.approved || 0) / total) * 100);
    },
    recentChanges() { return this.changeActivity.recent_changes || []; },
    recentMovements() { return this.data?.recent_movements || []; },
    recentActivities() { return this.data?.recent_activities || []; },

    alerts() {
      return this.data?.alerts || {
        warranty_expiring: 0, warranty_expired: 0, low_stock: 0,
        in_repair: 0, pending_changes: 0, overdue_interventions: 0, items: {},
      };
    },

    alertCards() {
      const a = this.alerts;
      return [
        {
          key: 'low_stock', label: 'Stock critique', count: a.low_stock,
          desc: 'Références en stock bas (≤ 1 unité)',
          bg: 'var(--brand-soft)', color: 'var(--brand)',
          icon: 'M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z',
          action: () => this.goToStock({ status: 'en_stock' }),
        },
        {
          key: 'warranty_expiring', label: 'Garanties < 30 jours', count: a.warranty_expiring,
          desc: 'Anticiper le renouvellement ou l’extension',
          bg: 'var(--warning-soft)', color: 'var(--warning)',
          icon: 'M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z',
          action: () => this.openAlertTab('warranty_expiring'),
        },
        {
          key: 'warranty_expired', label: 'Garanties expirées', count: a.warranty_expired,
          desc: 'Vérifier l’état et le support du parc',
          bg: 'var(--danger-soft)', color: 'var(--danger)',
          icon: 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z',
          action: () => this.openAlertTab('warranty_expired'),
        },
        {
          key: 'in_repair', label: 'En réparation', count: a.in_repair,
          desc: 'Équipements immobilisés en maintenance',
          bg: 'var(--warning-soft)', color: 'var(--warning)',
          icon: 'M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085',
          action: () => this.goToStock({ status: 'en_reparation' }),
        },
        {
          key: 'pending_changes', label: 'Changements à valider', count: a.pending_changes,
          desc: 'Demandes en attente de décision',
          bg: 'var(--info-soft)', color: 'var(--info)',
          icon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
          action: () => this.goToChanges({ status: 'pending' }),
        },
        {
          key: 'overdue_interventions', label: 'Interventions en retard', count: a.overdue_interventions,
          desc: 'Module maintenance non encore disponible',
          bg: 'var(--surface-3)', color: 'var(--ink-3)',
          icon: 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0',
          action: () => this.openAlertTab('overdue_interventions'),
        },
      ];
    },

    alertTabItems() {
      const a = this.alerts;
      return [
        { key: 'low_stock', label: 'Stock critique', badge: a.low_stock || 0 },
        { key: 'warranty_expiring', label: 'Garanties < 30 j', badge: a.warranty_expiring || 0 },
        { key: 'warranty_expired', label: 'Garanties expirées', badge: a.warranty_expired || 0 },
        { key: 'in_repair', label: 'En réparation', badge: a.in_repair || 0 },
        { key: 'pending_changes', label: 'À valider', badge: a.pending_changes || 0 },
        { key: 'overdue_interventions', label: 'En retard', badge: a.overdue_interventions || 0 },
      ];
    },

    currentAlertRows() {
      return this.alerts.items?.[this.activeAlertTab] || [];
    },

    departmentOptions() {
      const options = this.data?.filters?.options?.departments || [];
      return [{ value: '', label: 'Tous les départements' }, ...options];
    },
    categoryOptions() {
      const options = this.data?.filters?.options?.categories || [];
      return [{ value: '', label: 'Toutes les catégories' }, ...options];
    },
    statusOptions() {
      const options = this.data?.filters?.options?.statuses || [];
      return [{ value: '', label: 'Tous les états' }, ...options];
    },
  },

  watch: {
    selectedPeriod() {
      // géré par setPeriod
    },
  },

  async mounted() {
    const range = this.getDateRange();
    this.customFrom = range.from_date;
    this.customTo = range.to_date;
    await this.loadAll();
  },

  beforeUnmount() {
    this.cancelPending();
    clearTimeout(this.debounceTimer);
  },

  methods: {
    toIso(date) {
      const y = date.getFullYear();
      const m = String(date.getMonth() + 1).padStart(2, '0');
      const d = String(date.getDate()).padStart(2, '0');
      return `${y}-${m}-${d}`;
    },

    getDateRange() {
      const now = new Date();
      let from;
      let to;

      switch (this.selectedPeriod) {
        case 'today':
          from = new Date(now.getFullYear(), now.getMonth(), now.getDate());
          to = new Date(from);
          break;
        case 'week': {
          const day = (now.getDay() + 6) % 7; // lundi = 0
          from = new Date(now.getFullYear(), now.getMonth(), now.getDate() - day);
          to = new Date(from.getFullYear(), from.getMonth(), from.getDate() + 6);
          break;
        }
        case 'month':
          from = new Date(now.getFullYear(), now.getMonth(), 1);
          to = new Date(now.getFullYear(), now.getMonth() + 1, 0);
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
          from = this.customFrom ? new Date(this.customFrom + 'T00:00:00') : new Date(now.getFullYear(), now.getMonth(), 1);
          to = this.customTo ? new Date(this.customTo + 'T00:00:00') : new Date(now.getFullYear(), now.getMonth() + 1, 0);
          break;
        default:
          from = new Date(now.getFullYear(), now.getMonth(), 1);
          to = new Date(now.getFullYear(), now.getMonth() + 1, 0);
      }

      if (to < from) {
        return { from_date: this.toIso(to), to_date: this.toIso(from) };
      }
      return { from_date: this.toIso(from), to_date: this.toIso(to) };
    },

    setPeriod(period) {
      if (this.selectedPeriod === period) return;
      this.selectedPeriod = period;
      if (period === 'custom') {
        const range = this.getDateRange();
        this.customFrom = range.from_date;
        this.customTo = range.to_date;
      }
      this.loadAll();
    },

    onCustomFrom(value) {
      this.customFrom = value;
      this.scheduleCustomReload();
    },

    onCustomTo(value) {
      this.customTo = value;
      this.scheduleCustomReload();
    },

    scheduleCustomReload() {
      if (this.selectedPeriod !== 'custom' || !this.customFrom || !this.customTo) return;
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => this.loadAll(), 250);
    },

    onFilterChange(key, value) {
      this.filters[key] = value;
      this.loadAll();
    },

    cancelPending() {
      if (this.abortController) this.abortController.abort();
    },

    async refresh() {
      if (this.refreshing) return;
      this.refreshing = true;
      this.error = false;
      this.errorMessage = '';
      await this.loadAll();
      this.refreshing = false;
    },

    async loadAll() {
      this.cancelPending();
      this.abortController = new AbortController();

      this.loading = true;
      this.error = false;

      try {
        const range = this.dateRange;
        const prev = this.previousRange;
        const params = {
          from_date: range.from_date,
          to_date: range.to_date,
          prev_from_date: prev.from_date,
          prev_to_date: prev.to_date,
        };
        if (this.filters.department_id !== '') params.department_id = this.filters.department_id;
        if (this.filters.category_id !== '') params.category_id = this.filters.category_id;
        if (this.filters.status) params.status = this.filters.status;

        const res = await axios.get('/api/dashboard/stats', {
          signal: this.abortController.signal,
          params,
        });

        this.data = res.data.data;
        this.lastUpdated = new Date();
        this.error = false;

        // Onglet d'alerte par défaut : première alerte non vide.
        const tabs = this.alertTabItems;
        const firstNonEmpty = tabs.find((tab) => (tab.badge || 0) > 0);
        if (firstNonEmpty) this.activeAlertTab = firstNonEmpty.key;
      } catch (error) {
        if (axios.isCancel(error)) return;
        console.error('Erreur chargement dashboard:', error);
        this.error = true;
        this.errorMessage = 'Impossible de charger les données du tableau de bord.';
      } finally {
        this.loading = false;
      }
    },

    formatNumber(value) {
      return new Intl.NumberFormat('fr-FR').format(Number(value) || 0);
    },

    formatDate(value) {
      if (!value) return '—';
      const d = new Date(value);
      if (Number.isNaN(d.getTime())) return '—';
      return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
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

    rateWidth(rate) {
      return Math.min(100, Math.max(0, Number(rate) || 0)) + '%';
    },

    shareOfTotal(value, total) {
      if (!total) return 0;
      return Math.round(((Number(value) || 0) / total) * 100);
    },

    typeLabel(value) {
      if (!value) return '';
      const s = String(value);
      return s.charAt(0).toUpperCase() + s.slice(1);
    },

    statusLabel(status) {
      return { pending: 'En attente', approved: 'Approuvé', rejected: 'Rejeté' }[status] || status;
    },

    changeStatusVariant(status) {
      return { pending: 'warning', approved: 'success', rejected: 'danger' }[status] || 'neutral';
    },

    movementLabel(type) {
      return {
        entree: 'Entrée', sortie: 'Sortie', retour: 'Retour', transfert: 'Transfert',
        reparation: 'SAV', retour_reparation: 'Retour SAV', reforme: 'Réforme', perte: 'Perte',
      }[type] || this.typeLabel(type);
    },

    movementVariant(type) {
      return {
        entree: 'success', sortie: 'danger', retour: 'info', transfert: 'warning',
        reparation: 'warning', retour_reparation: 'info', reforme: 'neutral',
      }[type] || 'neutral';
    },

    activityLabel(event) {
      return {
        created: 'Création', updated: 'Modification', deleted: 'Suppression',
        assigned: 'Affectation', unassigned: 'Désaffectation', status_changed: 'Statut', movement: 'Mouvement',
      }[event] || this.typeLabel(event);
    },

    activityVariant(event) {
      return {
        created: 'success', updated: 'brand', deleted: 'danger', assigned: 'brand',
        unassigned: 'warning', status_changed: 'info', movement: 'info',
      }[event] || 'neutral';
    },

    goTo(path) {
      router.visit(path);
    },

    goToStock(params) {
      const query = new URLSearchParams();
      Object.entries(params || {}).forEach(([key, value]) => {
        if (value !== '' && value !== null && value !== undefined) query.append(key, value);
      });
      const qs = query.toString();
      router.visit('/stock/items' + (qs ? '?' + qs : ''));
    },

    goToChanges(params) {
      router.visit('/changements', { data: params || {} });
    },

    openAlertTab(key) {
      this.activeAlertTab = key;
      this.$nextTick(() => {
        document.querySelector('.dash-tabs-anchor')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      });
    },

    alertRowTitle(row) {
      if (this.activeAlertTab === 'pending_changes') return row.equipment_name || `Changement #${row.id}`;
      return row.name || `Équipement #${row.id}`;
    },

    alertRowSubtitle(row) {
      switch (this.activeAlertTab) {
        case 'low_stock':
          return `Stock restant : ${row.quantity} · ${row.item_code || 'Sans code'}${row.location ? ' · ' + row.location : ''}`;
        case 'warranty_expiring':
          return `Garantie jusqu'au ${this.formatDate(row.warranty_expiry)}${row.location ? ' · ' + row.location : ''}`;
        case 'warranty_expired':
          return `Garantie expirée le ${this.formatDate(row.warranty_expiry)}${row.location ? ' · ' + row.location : ''}`;
        case 'in_repair':
          return `${row.item_code || 'Sans code'}${row.location ? ' · ' + row.location : ''}`;
        case 'pending_changes':
          return `${this.typeLabel(row.equipment_type)} · ${row.changed_by} · ${this.formatDateTime(row.change_date)}`;
        default:
          return '';
      }
    },

    openAlertRow(row) {
      if (this.activeAlertTab === 'pending_changes') {
        this.goToChanges({ search: row.equipment_name || '' });
        return;
      }
      if (this.activeAlertTab === 'overdue_interventions') return;
      const search = row.item_code || row.name || '';
      this.goToStock({ search });
    },

    exportCsv() {
      if (!this.data) return;
      const rows = [];
      rows.push(['Rapport', 'Tableau de bord — Vue générale']);
      rows.push(['Période', `${this.dateRange.from_date} au ${this.dateRange.to_date}`]);
      rows.push([]);
      rows.push(['Indicateur', 'Valeur']);
      rows.push(['Total équipements', this.kpis.total]);
      rows.push(['Disponibles', this.kpis.available]);
      rows.push(['Affectés', this.kpis.assigned]);
      rows.push(['En maintenance', this.kpis.maintenance]);
      rows.push(['Taux de disponibilité (%)', this.kpis.availability_rate]);
      rows.push(["Taux d'affectation (%)", this.kpis.assignment_rate]);
      rows.push([]);
      rows.push(['Catégorie', 'Unités', 'Disponibles', 'Affectés', 'Maintenance']);
      this.categoryDistribution.forEach((row) => {
        rows.push([row.name, row.value, row.available, row.assigned, row.maintenance]);
      });
      rows.push([]);
      rows.push(['Département / localisation', 'Unités', 'Disponibles', 'Affectés', 'Maintenance']);
      this.departmentDistribution.forEach((row) => {
        rows.push([row.name, row.value, row.available, row.assigned, row.maintenance]);
      });
      rows.push([]);
      rows.push(['Changements', 'Valeur']);
      rows.push(['Total période', this.changeActivity.total]);
      rows.push(['Validés', this.changeActivity.approved]);
      rows.push(['En attente (toutes périodes)', this.changeActivity.pending_total]);
      rows.push(['Rejetés', this.changeActivity.rejected]);
      rows.push(['Période précédente', this.changeActivity.prev_total]);

      const csv = '\ufeff' + rows.map((row) => row.map((cell) => {
        const value = cell === null || cell === undefined ? '' : String(cell);
        return '"' + value.replace(/"/g, '""') + '"';
      }).join(';')).join('\r\n');

      const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      link.download = `dashboard-${this.dateRange.from_date}-${this.dateRange.to_date}.csv`;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);
      URL.revokeObjectURL(url);
    },
  },
};
</script>
