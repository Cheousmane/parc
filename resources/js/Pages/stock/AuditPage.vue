<template>
  <Head><title>Journal d'audit — Gestion Parc Informatique CALLME MALI</title></Head>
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
          <p class="dash-overline">Analyse · Audit</p>
          <h1 class="dash-title">Journal d'audit</h1>
          <p class="dash-subtitle">
            Tracez les créations, modifications et mouvements réalisés sur le parc et le stock.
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
            title="Actualiser le journal"
            aria-label="Actualiser le journal d'audit"
            @click="refresh"
          >
            <svg v-if="!refreshing" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
            </svg>
            Actualiser
          </BaseButton>
        </div>
      </header>

      <BaseAlert v-if="fetchError" variant="danger" title="Impossible de charger le journal d'audit.">
        {{ fetchError }}
        <template #action>
          <BaseButton variant="secondary" size="sm" @click="fetchLogs()">Réessayer</BaseButton>
        </template>
      </BaseAlert>

      <!-- Filtres -->
      <section class="card" aria-label="Filtres du journal d'audit">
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
          <BaseSelect
            v-model="filters.event"
            label="Événement"
            :options="eventOptions"
            placeholder="Tous les événements"
            @update:model-value="fetchLogs()"
          />
          <BaseDatePicker
            v-model="filters.from_date"
            label="Date de début"
            @update:model-value="fetchLogs()"
          />
          <BaseDatePicker
            v-model="filters.to_date"
            label="Date de fin"
            @update:model-value="fetchLogs()"
          />
        </div>
      </section>

      <!-- Journal -->
      <section class="card overflow-hidden">
        <div class="overflow-x-auto">
          <table class="table-modern min-w-[980px]">
            <thead>
              <tr>
                <th>Date</th>
                <th>Événement</th>
                <th>Type</th>
                <th>Élément concerné</th>
                <th>Par</th>
                <th>IP</th>
                <th style="text-align:right">Actions</th>
              </tr>
            </thead>
            <tbody>
              <template v-if="loading">
                <tr v-for="n in 6" :key="'sk' + n">
                  <td v-for="c in 7" :key="c">
                    <BaseSkeleton :width="skeletonWidths[(n + c) % skeletonWidths.length]" height="12px" />
                  </td>
                </tr>
              </template>
              <tr v-else-if="!logs.length">
                <td colspan="7" class="!py-0">
                  <BaseEmptyState
                    title="Aucune entrée d'audit"
                    :description="activeFiltersCount
                      ? 'Aucune action ne correspond aux filtres sélectionnés.'
                      : 'Les actions réalisées sur l’application apparaîtront ici.'"
                  >
                    <template #icon>
                      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                      </svg>
                    </template>
                    <template #action>
                      <BaseButton v-if="activeFiltersCount" variant="secondary" size="sm" @click="resetFilters">
                        Réinitialiser les filtres
                      </BaseButton>
                    </template>
                  </BaseEmptyState>
                </td>
              </tr>
              <tr v-for="log in logs" :key="log.id">
                <td class="whitespace-nowrap" style="color: var(--ink-2)">{{ formatDate(log.created_at) }}</td>
                <td>
                  <BaseBadge :variant="eventVariant(log.event)" dot>{{ eventLabel(log.event) }}</BaseBadge>
                </td>
                <td class="whitespace-nowrap">
                  <span class="font-mono text-xs" style="color: var(--ink-2)">{{ shortClass(log.auditable_type) }}</span>
                </td>
                <td>
                  <span class="font-mono text-xs" style="color: var(--ink-3)">{{ log.auditable_id }}</span>
                </td>
                <td>
                  <span class="text-xs font-medium" style="color: var(--ink)">{{ log.performed_by || 'Système' }}</span>
                </td>
                <td>
                  <span class="font-mono text-xs" style="color: var(--ink-3)">{{ log.ip_address || '—' }}</span>
                </td>
                <td>
                  <div class="flex items-center justify-end gap-1">
                    <button
                      type="button"
                      class="icon-btn icon-btn-sm"
                      title="Voir les détails"
                      aria-label="Voir les détails de l'entrée d'audit"
                      @click="showDetail(log)"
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
      :model-value="!!detailLog"
      :title="detailLog ? eventLabel(detailLog.event) : 'Entrée d’audit'"
      :subtitle="detailLog ? `Audit #${detailLog.id}` : ''"
      size="md"
      @update:model-value="detailLog = null"
    >
      <div v-if="detailLog" class="flex flex-col gap-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Date</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">{{ formatDate(detailLog.created_at) }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Événement</span>
            <span class="mt-0.5">
              <BaseBadge :variant="eventVariant(detailLog.event)" dot>{{ eventLabel(detailLog.event) }}</BaseBadge>
            </span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Type</span>
            <span class="mt-0.5 font-mono text-xs break-all" style="color: var(--ink)">{{ detailLog.auditable_type }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Élément concerné</span>
            <span class="mt-0.5 font-mono text-xs" style="color: var(--ink)">{{ detailLog.auditable_id }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">Par</span>
            <span class="mt-0.5 text-sm" style="color: var(--ink)">{{ detailLog.performed_by || 'Système' }}</span>
          </div>
          <div class="flex flex-col">
            <span class="text-[11px] font-semibold uppercase tracking-wider" style="color: var(--ink-3)">IP</span>
            <span class="mt-0.5 font-mono text-xs" style="color: var(--ink)">{{ detailLog.ip_address || '—' }}</span>
          </div>
        </div>

        <div v-if="detailLog.old_values" class="pt-4 border-t" style="border-color: var(--line)">
          <h4 class="m-0 mb-2 text-[13px] font-semibold" style="color: var(--ink)">Anciennes valeurs</h4>
          <pre class="m-0 font-mono text-[11px] leading-relaxed rounded-xl p-3 overflow-auto max-h-[180px]" style="background: var(--surface-2); border: 1px solid var(--line); color: var(--ink-2)">{{ stringifyValues(detailLog.old_values) }}</pre>
        </div>

        <div v-if="detailLog.new_values" class="pt-4 border-t" style="border-color: var(--line)">
          <h4 class="m-0 mb-2 text-[13px] font-semibold" style="color: var(--ink)">Nouvelles valeurs</h4>
          <pre class="m-0 font-mono text-[11px] leading-relaxed rounded-xl p-3 overflow-auto max-h-[180px]" style="background: var(--surface-2); border: 1px solid var(--line); color: var(--ink-2)">{{ stringifyValues(detailLog.new_values) }}</pre>
        </div>
      </div>
      <template #footer>
        <BaseButton variant="secondary" @click="detailLog = null">Fermer</BaseButton>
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
import BaseSelect from '../../components/ui/BaseSelect.vue';
import BaseDatePicker from '../../components/ui/BaseDatePicker.vue';
import BaseModal from '../../components/ui/BaseModal.vue';
import BasePagination from '../../components/ui/BasePagination.vue';
import BaseSkeleton from '../../components/ui/BaseSkeleton.vue';
import BaseEmptyState from '../../components/ui/BaseEmptyState.vue';

export default {
  components: {
    AppLayout,
    BaseButton, BaseBadge, BaseAlert, BaseSelect, BaseDatePicker,
    BaseModal, BasePagination, BaseSkeleton, BaseEmptyState,
  },
  data() {
    return {
      logs: [],
      pagination: null,
      loading: true,
      refreshing: false,
      fetchError: '',
      lastUpdated: null,
      filters: { event: '', from_date: '', to_date: '' },
      events: ['created', 'updated', 'deleted', 'assigned', 'unassigned', 'status_changed', 'movement'],
      detailLog: null,
      skeletonWidths: ['52%', '86%', '64%', '44%', '70%', '38%', '58%'],
    };
  },
  computed: {
    activeFiltersCount() {
      return [this.filters.event, this.filters.from_date, this.filters.to_date].filter(Boolean).length;
    },
    eventOptions() {
      return [
        { value: '', label: 'Tous les événements' },
        ...this.events.map(ev => ({ value: ev, label: this.eventLabel(ev) })),
      ];
    },
    totalLabel() {
      const total = this.pagination?.total || 0;
      return total === 0
        ? 'Aucune entrée enregistrée'
        : `${new Intl.NumberFormat('fr-FR').format(total)} entrée${total > 1 ? 's' : ''} au total`;
    },
  },
  methods: {
    async fetchLogs(url = '/api/audit-logs') {
      this.loading = true;
      this.fetchError = '';
      try {
        const params = new URLSearchParams();
        Object.entries(this.filters).forEach(([k, v]) => { if (v) params.append(k, v); });
        const page = url ? new URL(url, window.location.origin).searchParams.get('page') : null;
        if (page) params.append('page', page);
        const res = await axios.get('/api/audit-logs?' + params.toString());
        this.logs = res.data.data.data;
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
        this.fetchError = e.response?.data?.message || "Erreur de chargement du journal d'audit.";
        showToast({ type: 'error', message: "Erreur de chargement de l'audit." });
      } finally {
        this.loading = false;
      }
    },
    async refresh() {
      if (this.refreshing) return;
      this.refreshing = true;
      const page = this.pagination?.current_page || 1;
      await this.fetchLogs(page > 1 ? `/api/audit-logs?page=${page}` : '/api/audit-logs');
      this.refreshing = false;
    },
    goToPage(p) {
      if (!p || !this.pagination || p < 1 || p > this.pagination.last_page || p === this.pagination.current_page) return;
      this.fetchLogs(`/api/audit-logs?page=${p}`);
    },
    resetFilters() {
      this.filters = { event: '', from_date: '', to_date: '' };
      this.fetchLogs();
    },
    showDetail(log) { this.detailLog = log; },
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
    shortClass(cls) { return cls?.split('\\').pop() || '—'; },
    entityLabel(log) {
      const map = {
        Item: 'Équipement',
        StockMovement: 'Mouvement de stock',
        ItemAssignment: 'Affectation',
        EquipmentChange: 'Changement',
        User: 'Utilisateur',
        Category: 'Catégorie',
        Supplier: 'Fournisseur',
        Location: 'Lieu',
      };
      const type = this.shortClass(log?.auditable_type);
      const name = map[type] || type || 'Élément';
      return log?.auditable_id ? `${name} #${log.auditable_id}` : name;
    },
    detailRows(values) {
      if (!values) return [];
      let obj = values;
      if (typeof values === 'string') {
        try { obj = JSON.parse(values); } catch { return [{ key: 'value', label: 'Détail', value: values }]; }
      }
      if (!obj || typeof obj !== 'object' || Array.isArray(obj)) return [];
      const labels = {
        movement_type: 'Type de mouvement',
        movement_id: 'N° de mouvement',
        reason: 'Motif',
        notes: 'Notes',
        status: 'Statut',
        name: 'Nom',
        quantity: 'Quantité',
        location_id: 'Lieu',
        item_id: 'Équipement',
        performed_by: 'Réalisé par',
        assigned_to_name: "Affecté à",
        assigned_to_type: "Type d'affectation",
        from_location_id: "Lieu d'origine",
        to_location_id: 'Lieu de destination',
        reference_number: 'N° de référence',
        change_date: 'Date',
        created_at: 'Créé le',
        updated_at: 'Mis à jour le',
      };
      const format = (v) => {
        if (v === null || v === undefined || v === '') return '—';
        if (typeof v === 'boolean') return v ? 'Oui' : 'Non';
        if (typeof v === 'object') return JSON.stringify(v);
        const maps = {
          retour: 'Retour', entree: 'Entrée', sortie: 'Sortie', transfert: 'Transfert',
          reparation: 'Réparation', retour_reparation: 'Retour de réparation', reforme: 'Réforme',
          en_stock: 'En stock', affecte: 'Affecté', en_reparation: 'En réparation', perdu: 'Perdu',
          pending: 'En attente', approved: 'Approuvé', rejected: 'Rejeté',
        };
        return maps[v] || String(v);
      };
      return Object.entries(obj).map(([key, value]) => ({
        key,
        label: labels[key] || key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()),
        value: format(value),
      }));
    },
    stringifyValues(values) {
      if (values === null || values === undefined) return '—';
      if (typeof values === 'string') return values;
      try { return JSON.stringify(values, null, 2); } catch { return String(values); }
    },
    eventLabel(e) {
      const map = {
        created: 'Création', updated: 'Modification', deleted: 'Suppression',
        assigned: 'Affectation', unassigned: 'Libération', status_changed: 'Changement statut',
        movement: 'Mouvement',
      };
      return map[e] || e;
    },
    eventVariant(e) {
      const map = {
        created: 'success', updated: 'info', deleted: 'danger', assigned: 'brand',
        unassigned: 'warning', status_changed: 'warning', movement: 'info',
      };
      return map[e] || 'neutral';
    },
  },
  mounted() {
    this.fetchLogs();
  },
};
</script>
