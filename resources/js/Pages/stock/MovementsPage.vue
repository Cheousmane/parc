<template>
  <Head><title>Mouvements — Gestion Parc Informatique CALLME MALI</title></Head>
  <app-layout>
    <template #header>
      <button
        @click="$inertia.visit('/stock')"
        class="icon-btn"
        title="Retour à la vue stock"
        aria-label="Retour à la vue stock"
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
          <p class="dash-overline">Opérations · Stock</p>
          <h1 class="dash-title">Mouvements</h1>
          <p class="dash-subtitle">
            Suivez les entrées, sorties, transferts et retours enregistrés sur le parc informatique.
          </p>
        </div>
        <div class="dash-head-actions">
          <span v-if="lastUpdated" class="dash-updated" :title="formatDate(lastUpdated.toISOString())">
            <span class="dash-updated-dot" aria-hidden="true"></span>
            Actualisé {{ formatTime(lastUpdated) }}
          </span>
          <BaseButton
            variant="secondary"
            size="sm"
            :loading="refreshing"
            title="Actualiser les mouvements"
            aria-label="Actualiser les mouvements"
            @click="refresh"
          >
            <svg v-if="!refreshing" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Actualiser
          </BaseButton>
          <BaseButton
            variant="secondary"
            size="sm"
            :loading="exporting"
            title="Exporter au format Excel"
            @click="exportCsv"
          >
            <svg v-if="!exporting" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            {{ exporting ? 'Export…' : 'Excel' }}
          </BaseButton>
        </div>
      </header>

      <BaseAlert v-if="fetchError" variant="danger" title="Impossible de charger les mouvements.">
        {{ fetchError }}
        <template #action>
          <BaseButton variant="secondary" size="sm" @click="fetchMovements()">Réessayer</BaseButton>
        </template>
      </BaseAlert>

      <!-- Filtres -->
      <section class="card" aria-label="Filtres des mouvements">
        <div class="card-head has-divider">
          <div>
            <h2 class="card-title">Filtres</h2>
            <p class="card-subtitle">{{ totalLabel }}</p>
          </div>
          <div class="card-actions">
            <BaseBadge v-if="activeFiltersCount" variant="brand">
              {{ activeFiltersCount }} actif{{ activeFiltersCount > 1 ? 's' : '' }}
            </BaseBadge>
            <BaseButton variant="ghost" size="sm" @click="resetFilters">Réinitialiser</BaseButton>
          </div>
        </div>
        <div class="dash-filterbar">
          <div class="sm:col-span-2">
            <BaseInput
              v-model="filters.search"
              label="Recherche"
              placeholder="Équipement, motif, référence…"
              @update:model-value="debouncedSearch"
            >
              <template #prefix>
                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
              </template>
            </BaseInput>
          </div>
          <BaseSelect
            v-model="filters.movement_type"
            label="Type de mouvement"
            :options="movementTypeOptions"
            placeholder="Tous les types"
            @update:model-value="fetchMovements()"
          />
          <BaseDatePicker
            v-model="filters.from_date"
            label="Date de début"
            @update:model-value="fetchMovements()"
          />
          <BaseDatePicker
            v-model="filters.to_date"
            label="Date de fin"
            @update:model-value="fetchMovements()"
          />
        </div>
      </section>

      <!-- Journal des mouvements -->
      <section class="card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="table-modern min-w-[1040px]">
            <thead>
              <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Équipement</th>
                <th>Motif</th>
                <th>Référence</th>
                <th>Par</th>
                <th style="text-align:center">Qté</th>
                <th style="text-align:right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <template v-if="loading">
                <tr v-for="n in 6" :key="'sk' + n">
                  <td v-for="c in 8" :key="c">
                    <BaseSkeleton :width="skeletonWidths[(n + c) % skeletonWidths.length]" height="12px" />
                  </td>
                </tr>
              </template>
              <tr v-else-if="!movements.length">
                <td colspan="8" class="!py-0">
                  <BaseEmptyState
                    title="Aucun mouvement trouvé"
                    :description="hasActiveFilters
                      ? 'Aucun mouvement ne correspond aux filtres sélectionnés.'
                      : 'Les mouvements de stock apparaîtront ici dès la première opération enregistrée.'"
                  >
                    <template #icon>
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                      </svg>
                    </template>
                    <template #action>
                      <BaseButton v-if="hasActiveFilters" variant="secondary" size="sm" @click="resetFilters">
                        Réinitialiser les filtres
                      </BaseButton>
                    </template>
                  </BaseEmptyState>
                </td>
              </tr>
              <tr v-for="m in movements" :key="m.id">
                <td class="whitespace-nowrap" style="color: var(--ink-2)">{{ formatDate(m.movement_date) }}</td>
                <td>
                  <BaseBadge :variant="movementVariant(m.movement_type)" dot>{{ movementLabel(m.movement_type) }}</BaseBadge>
                </td>
                <td>
                  <p class="m-0 font-semibold truncate max-w-[220px]" style="color: var(--ink)">{{ m.item?.name || '—' }}</p>
                </td>
                <td>
                  <span class="block truncate max-w-[220px]" :title="m.reason || ''" style="color: var(--ink-2)">
                    {{ m.reason || '—' }}
                  </span>
                </td>
                <td class="whitespace-nowrap">
                  <span class="font-mono text-xs" style="color: var(--ink-3)">{{ m.reference_number || '—' }}</span>
                </td>
                <td>
                  <span class="text-xs" style="color: var(--ink-2)">{{ m.performed_by || '—' }}</span>
                </td>
                <td style="text-align:center">
                  <span class="dash-chip tnum">{{ m.quantity ?? 1 }}</span>
                </td>
                <td>
                  <div class="flex items-center justify-end gap-1">
                    <button
                      type="button"
                      class="icon-btn icon-btn-sm"
                      title="Voir les détails"
                      aria-label="Voir les détails du mouvement"
                      @click="showDetail(m)"
                    >
                      <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                      </svg>
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="px-4 py-3 border-t" style="border-color: var(--line)">
          <BasePagination
            :current-page="pagination?.current_page || 1"
            :last-page="pagination?.last_page || 1"
            :total="pagination?.total || 0"
            :per-page="pagination?.per_page || 20"
            @change="goToPage"
          />
        </div>
      </section>
    </div>

    <!-- Modal Détails -->
    <BaseModal
      :model-value="!!detailMovement"
      :title="detailMovement ? movementLabel(detailMovement.movement_type) : 'Mouvement'"
      :subtitle="detailMovement ? [detailMovement.item?.name, formatDate(detailMovement.movement_date)].filter(Boolean).join(' · ') : ''"
      size="md"
      @update:model-value="detailMovement = null"
    >
      <div v-if="detailMovement" class="flex flex-col gap-5">
        <div class="flex flex-wrap items-center gap-2">
          <BaseBadge :variant="movementVariant(detailMovement.movement_type)" dot>
            {{ movementLabel(detailMovement.movement_type) }}
          </BaseBadge>
          <span class="text-xs" style="color: var(--ink-3)">{{ formatDate(detailMovement.movement_date) }}</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Équipement</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">{{ detailMovement.item?.name || '—' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Quantité</span>
            <span class="mt-0.5 text-sm font-semibold tnum" style="color: var(--ink)">{{ detailMovement.quantity ?? 1 }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Référence</span>
            <span class="mt-0.5 font-mono text-sm" style="color: var(--ink)">{{ detailMovement.reference_number || '—' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Effectué par</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">{{ detailMovement.performed_by || '—' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">De</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">
              {{ detailMovement.from_location?.name || detailMovement.from_assignee || '—' }}
            </span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Vers</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">
              {{ detailMovement.to_location?.name || detailMovement.to_assignee || '—' }}
            </span>
          </div>
        </div>

        <div class="pt-4 border-t" style="border-color: var(--line)">
          <h4 class="m-0 mb-2 text-[13px] font-semibold" style="color: var(--ink)">Motif</h4>
          <p class="m-0 text-sm rounded-xl p-3" style="background: var(--surface-2); border: 1px solid var(--line); color: var(--ink-2)">
            {{ detailMovement.reason || '—' }}
          </p>
        </div>

        <div v-if="detailMovement.notes" class="pt-4 border-t" style="border-color: var(--line)">
          <h4 class="m-0 mb-2 text-[13px] font-semibold" style="color: var(--ink)">Notes</h4>
          <p class="m-0 text-sm rounded-xl p-3 whitespace-pre-line" style="background: var(--surface-2); border: 1px solid var(--line); color: var(--ink-2)">
            {{ detailMovement.notes }}
          </p>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="detailMovement = null">Fermer</BaseButton>
      </template>
    </BaseModal>
  </app-layout>
</template>

<script>
import axios from 'axios';
import { Head } from '@inertiajs/vue3';
import AppLayout from '../AppLayout.vue';
import { showToast } from '../../stores/toast';
import BaseButton from '../../components/ui/BaseButton.vue';
import BaseBadge from '../../components/ui/BaseBadge.vue';
import BaseAlert from '../../components/ui/BaseAlert.vue';
import BaseInput from '../../components/ui/BaseInput.vue';
import BaseSelect from '../../components/ui/BaseSelect.vue';
import BaseDatePicker from '../../components/ui/BaseDatePicker.vue';
import BaseModal from '../../components/ui/BaseModal.vue';
import BasePagination from '../../components/ui/BasePagination.vue';
import BaseSkeleton from '../../components/ui/BaseSkeleton.vue';
import BaseEmptyState from '../../components/ui/BaseEmptyState.vue';

export default {
  components: {
    AppLayout,
    BaseButton, BaseBadge, BaseAlert, BaseInput, BaseSelect, BaseDatePicker,
    BaseModal, BasePagination, BaseSkeleton, BaseEmptyState,
  },
  data() {
    return {
      movements: [],
      pagination: null,
      loading: true,
      refreshing: false,
      exporting: false,
      fetchError: '',
      lastUpdated: null,
      debounceTimer: null,
      filters: { search: '', movement_type: '', from_date: '', to_date: '' },
      movementTypes: {
        entree: 'Entrée', sortie: 'Sortie', retour: 'Retour', transfert: 'Transfert',
        reparation: 'Réparation', retour_reparation: 'Retour rép.', reforme: 'Réforme',
      },
      detailMovement: null,
      skeletonWidths: ['46%', '72%', '88%', '62%', '38%', '58%', '44%', '66%'],
    };
  },
  computed: {
    hasActiveFilters() {
      return !!(this.filters.search || this.filters.movement_type || this.filters.from_date || this.filters.to_date);
    },
    activeFiltersCount() {
      return [this.filters.search, this.filters.movement_type, this.filters.from_date, this.filters.to_date].filter(Boolean).length;
    },
    movementTypeOptions() {
      return [
        { value: '', label: 'Tous les types' },
        ...Object.entries(this.movementTypes).map(([value, label]) => ({ value, label })),
      ];
    },
    totalLabel() {
      const total = this.pagination?.total || 0;
      return total === 0
        ? 'Aucun mouvement enregistré'
        : `${new Intl.NumberFormat('fr-FR').format(total)} mouvement${total > 1 ? 's' : ''} au total`;
    },
  },
  methods: {
    async fetchMovements(url = '/api/stock-movements') {
      this.loading = true;
      this.fetchError = '';
      try {
        const params = new URLSearchParams();
        Object.entries(this.filters).forEach(([k, v]) => { if (v) params.append(k, v); });
        const page = url ? new URL(url, window.location.origin).searchParams.get('page') : null;
        if (page) params.append('page', page);
        const res = await axios.get('/api/stock-movements?' + params.toString());
        this.movements = res.data.data.data;
        this.pagination = {
          current_page: res.data.data.current_page,
          last_page: res.data.data.last_page,
          total: res.data.data.total,
          per_page: res.data.data.per_page || 20,
          prev_page_url: res.data.data.prev_page_url,
          next_page_url: res.data.data.next_page_url,
        };
        this.lastUpdated = new Date();
      } catch (e) {
        this.fetchError = e.response?.data?.message || 'Erreur de chargement des mouvements.';
        showToast({ type: 'error', message: 'Erreur de chargement des mouvements.' });
      } finally {
        this.loading = false;
      }
    },
    async refresh() {
      if (this.refreshing) return;
      this.refreshing = true;
      const page = this.pagination?.current_page || 1;
      await this.fetchMovements(page > 1 ? `/api/stock-movements?page=${page}` : '/api/stock-movements');
      this.refreshing = false;
    },
    goToPage(p) {
      if (!p || !this.pagination || p < 1 || p > this.pagination.last_page || p === this.pagination.current_page) return;
      this.fetchMovements(`/api/stock-movements?page=${p}`);
    },
    resetFilters() {
      this.filters = { search: '', movement_type: '', from_date: '', to_date: '' };
      this.fetchMovements();
    },
    debouncedSearch() {
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => this.fetchMovements(), 350);
    },
    showDetail(m) { this.detailMovement = m; },
    async exportCsv() {
      this.exporting = true;
      try {
        const params = new URLSearchParams();
        Object.entries(this.filters).forEach(([k, v]) => { if (v) params.append(k, v); });
        const res = await axios.get('/api/stock-movements/export/excel?' + params.toString(), { responseType: 'blob' });
        const url = window.URL.createObjectURL(new Blob([res.data]));
        const a = document.createElement('a');
        a.href = url;
        a.download = 'mouvements-' + new Date().toISOString().slice(0, 10) + '.xlsx';
        a.click();
        window.URL.revokeObjectURL(url);
        showToast({ type: 'success', message: 'Export Excel téléchargé.' });
      } catch {
        showToast({ type: 'error', message: "Erreur d'export." });
      } finally {
        this.exporting = false;
      }
    },
    formatDate(d) {
      if (!d) return '—';
      const date = new Date(d);
      if (Number.isNaN(date.getTime())) return '—';
      return date.toLocaleDateString('fr-FR', {
        day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit',
      });
    },
    formatTime(d) {
      if (!d) return '';
      const date = new Date(d);
      if (Number.isNaN(date.getTime())) return '';
      return date.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    },
    movementLabel(t) { return this.movementTypes[t] || t; },
    movementVariant(t) {
      const map = {
        entree: 'success', sortie: 'warning', retour: 'info', transfert: 'brand',
        reparation: 'danger', retour_reparation: 'info', reforme: 'neutral',
      };
      return map[t] || 'neutral';
    },
  },
  mounted() {
    this.fetchMovements();
  },
  beforeUnmount() {
    clearTimeout(this.debounceTimer);
  },
};
</script>
