<template>
  <Head><title>Mouvements — Gestion de Stock</title></Head>
  <app-layout>
    <template #header>
      <button @click="$inertia.visit('/stock')" class="grid place-items-center w-9 h-9 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-800 dark:hover:text-slate-100 transition" title="Retour" aria-label="Retour">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m7-7l-7 7 7 7"/></svg>
      </button>
    </template>

    <div class="lp-head">
      <div>
        <p class="lp-overline">Opérations</p>
        <div class="lp-title-row">
          <h1 class="lp-title">Mouvements</h1>
          <span class="lp-count">{{ pagination ? pagination.total : 0 }}</span>
        </div>
        <p class="lp-desc">Suivez les entrées, sorties et transferts de votre parc informatique.</p>
      </div>
      <div class="flex items-center gap-2 flex-wrap">
        <button @click="exportCsv" :disabled="exporting" class="btn btn-secondary">
          <svg class="w-4 h-4" :class="{ 'animate-spin': exporting }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
          {{ exporting ? 'Export...' : 'Exporter' }}
        </button>
      </div>
    </div>

    <div class="lp-stats">
      <button type="button" class="lp-stat" :class="{ active: !filters.movement_type }" @click="setType('')">
        <div class="lp-stat-ic" style="background:#eff6ff;color:#2563eb"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg></div>
        <div><p class="lp-stat-label">Total mouvements</p><p class="lp-stat-value">{{ pagination ? pagination.total : '—' }}</p></div>
      </button>
      <button type="button" class="lp-stat" :class="{ active: filters.movement_type==='entree' }" @click="setType('entree')">
        <div class="lp-stat-ic" style="background:#ecfdf5;color:#059669"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m0 0l-6-6m6 6l6-6"/></svg></div>
        <div><p class="lp-stat-label">Entrées</p><p class="lp-stat-value" style="font-size:16px;color:var(--ink-2)">Filtrer</p></div>
      </button>
      <button type="button" class="lp-stat" :class="{ active: filters.movement_type==='sortie' }" @click="setType('sortie')">
        <div class="lp-stat-ic" style="background:#fff7ed;color:#ea580c"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 20V4m0 0l-6 6m6-6l6 6"/></svg></div>
        <div><p class="lp-stat-label">Sorties</p><p class="lp-stat-value" style="font-size:16px;color:var(--ink-2)">Filtrer</p></div>
      </button>
      <button type="button" class="lp-stat" :class="{ active: filters.movement_type==='transfert' }" @click="setType('transfert')">
        <div class="lp-stat-ic" style="background:#f5f3ff;color:#7c3aed"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4 4 4m6 0v12m0 0 4-4m-4 4-4-4"/></svg></div>
        <div><p class="lp-stat-label">Transferts</p><p class="lp-stat-value" style="font-size:16px;color:var(--ink-2)">Filtrer</p></div>
      </button>
    </div>

    <div class="lp-panel" style="position:relative;z-index:5">
      <div class="lp-panel-head">
        <div class="lp-panel-title">
          <svg class="w-4 h-4" style="color:var(--ink-3)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
          Filtres
          <span v-if="activeFiltersCount" class="lp-count" style="min-width:auto;padding:2px 8px;font-size:10px;color:#2563eb;background:#eff6ff;border-color:#dbeafe">{{ activeFiltersCount }} actif{{ activeFiltersCount>1?'s':'' }}</span>
        </div>
        <button @click="resetFilters" class="text-[12px] font-medium" style="color:var(--ink-3)">Réinitialiser</button>
      </div>
      <div class="lp-filters">
        <div>
          <label class="lp-label">Recherche</label>
          <input v-model="filters.search" @input="debouncedSearch" placeholder="Équipement, motif, référence..." class="lp-input" />
        </div>
        <div>
          <label class="lp-label">Type de mouvement</label>
          <AppSelect
            :modelValue="filters.movement_type"
            @update:modelValue="val => { filters.movement_type = val; fetchMovements(); }"
            :options="movementTypeOptions"
            placeholder="Tous les types"
          />
        </div>
        <div>
          <label class="lp-label">Date de début</label>
          <input type="date" v-model="filters.from_date" @change="fetchMovements()" class="lp-input" />
        </div>
        <div>
          <label class="lp-label">Date de fin</label>
          <input type="date" v-model="filters.to_date" @change="fetchMovements()" class="lp-input" />
        </div>
        <div style="display:flex;align-items:flex-end">
          <div style="font-size:12px;color:var(--ink-3);padding-bottom:10px"><strong style="color:var(--ink)">{{ pagination ? pagination.total : 0 }}</strong> résultat{{ (pagination?.total||0) > 1 ? 's' : '' }}</div>
        </div>
      </div>
    </div>

    <div class="lp-panel" style="overflow:hidden;margin-bottom:0">
      <div class="lp-table-wrap">
        <table class="lp-table" style="min-width:1050px">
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
            <tr v-if="loading" v-for="n in 6" :key="'s'+n">
              <td v-for="c in 8" :key="c"><span class="skel" style="width:80%;height:10px"></span></td>
            </tr>
            <tr v-else-if="!movements.length">
              <td colspan="8">
                <div class="empty-state">
                  <div class="empty-icon"><svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg></div>
                  <p class="empty-title">Aucun mouvement trouvé</p>
                  <p class="empty-desc">{{ hasActiveFilters ? 'Aucun mouvement ne correspond aux filtres sélectionnés.' : 'Les mouvements de stock apparaîtront ici.' }}</p>
                  <button v-if="hasActiveFilters" @click="resetFilters" class="btn btn-secondary btn-sm">Réinitialiser les filtres</button>
                </div>
              </td>
            </tr>
            <tr v-for="m in movements" :key="m.id" class="data-row">
              <td style="white-space:nowrap">
                <div style="color:var(--ink);font-variant-numeric:tabular-nums">{{ formatDate(m.movement_date) }}</div>
              </td>
              <td>
                <span class="lp-pill" :class="movementPill(m.movement_type)"><span class="lp-pill-dot" :class="movementDot(m.movement_type)"></span>{{ movementLabel(m.movement_type) }}</span>
              </td>
              <td style="color:var(--ink);font-weight:500">{{ m.item?.name || '—' }}</td>
              <td><span class="truncate-text" :title="m.reason" style="max-width:220px;display:inline-block;overflow:hidden;text-overflow:ellipsis;vertical-align:bottom">{{ m.reason || '—' }}</span></td>
              <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;color:var(--ink-3)">{{ m.reference_number || '—' }}</td>
              <td>{{ m.performed_by || '—' }}</td>
              <td style="text-align:center"><span class="qty-pill">{{ m.quantity ?? 1 }}</span></td>
              <td style="text-align:right">
                <button @click="showDetail(m)" class="action-btn action-btn-view" title="Voir les détails" aria-label="Voir les détails" style="opacity:1">
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="lp-table-foot">
        <p class="text-[13px]" style="color:var(--ink-3)">
          <template v-if="pagination && pagination.total">Affichage de <strong style="color:var(--ink)">{{ ((pagination.current_page-1)*(pagination.per_page||20))+1 }}</strong> à <strong style="color:var(--ink)">{{ Math.min(pagination.current_page*(pagination.per_page||20), pagination.total) }}</strong> sur <strong style="color:var(--ink)">{{ pagination.total }}</strong> résultat{{ pagination.total>1?'s':'' }}</template>
          <template v-else>0 résultat</template>
        </p>
        <div class="flex items-center gap-3 flex-wrap">
          <span class="text-[13px]" style="color:var(--ink-3)">Page <strong style="color:var(--ink)">{{ pagination?.current_page || 1 }}</strong> / {{ pagination?.last_page || 1 }}</span>
          <div class="flex items-center gap-2">
            <button @click="goToPage((pagination?.current_page||1) - 1)" :disabled="!pagination?.prev_page_url || loading" class="btn btn-secondary btn-sm" style="min-height:36px">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19l-7-7 7-7"/></svg>Précédent
            </button>
            <button @click="goToPage((pagination?.current_page||1) + 1)" :disabled="!pagination?.next_page_url || loading" class="btn btn-secondary btn-sm" style="min-height:36px">
              Suivant<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5l7 7-7 7"/></svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Modal Détails -->
    <transition name="modal-fade">
      <div v-if="detailMovement" @click.self="detailMovement = null" class="modal-overlay" role="dialog" aria-modal="true">
        <div class="modal-panel" style="max-width:560px">
          <div class="modal-head">
            <div>
              <p class="modal-overline">Mouvement</p>
              <h2 class="modal-title">{{ movementLabel(detailMovement.movement_type) }}</h2>
            </div>
            <button @click="detailMovement = null" class="modal-close" aria-label="Fermer"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
          </div>
          <div class="modal-body">
            <div class="detail-status-row" style="margin-bottom:18px">
              <span class="lp-pill" :class="movementPill(detailMovement.movement_type)"><span class="lp-pill-dot" :class="movementDot(detailMovement.movement_type)"></span>{{ movementLabel(detailMovement.movement_type) }}</span>
              <span class="detail-date">{{ formatDate(detailMovement.movement_date) }}</span>
            </div>
            <div class="detail-grid">
              <div class="detail-field"><p class="detail-label">Équipement</p><p class="detail-value">{{ detailMovement.item?.name || '—' }}</p></div>
              <div class="detail-field"><p class="detail-label">Quantité</p><p class="detail-value">{{ detailMovement.quantity ?? 1 }}</p></div>
              <div class="detail-field"><p class="detail-label">Référence</p><p class="detail-value mono">{{ detailMovement.reference_number || '—' }}</p></div>
              <div class="detail-field"><p class="detail-label">Effectué par</p><p class="detail-value">{{ detailMovement.performed_by || '—' }}</p></div>
              <div class="detail-field"><p class="detail-label">De</p><p class="detail-value">{{ detailMovement.from_location?.name || detailMovement.from_assignee || '—' }}</p></div>
              <div class="detail-field"><p class="detail-label">Vers</p><p class="detail-value">{{ detailMovement.to_location?.name || detailMovement.to_assignee || '—' }}</p></div>
            </div>
            <div class="detail-block"><p class="detail-label">Motif</p><p class="detail-value detail-value-block">{{ detailMovement.reason || '—' }}</p></div>
            <div v-if="detailMovement.notes" class="detail-block"><p class="detail-label">Notes</p><p class="detail-value detail-value-block">{{ detailMovement.notes }}</p></div>
          </div>
          <div class="modal-foot"><div></div><button @click="detailMovement = null" class="btn btn-secondary">Fermer</button></div>
        </div>
      </div>
    </transition>
  </app-layout>
</template>

<script>
import axios from 'axios';
import { Head } from '@inertiajs/vue3';
import AppLayout from '../AppLayout.vue';
import { showToast } from '../../stores/toast';
import AppSelect from '../../components/AppSelect.vue';

export default {
  components: { AppLayout, AppSelect },
  data() {
    return {
      movements: [],
      pagination: null,
      loading: true,
      exporting: false,
      debounceTimer: null,
      filters: { search: '', movement_type: '', from_date: '', to_date: '' },
      movementTypes: { entree: 'Entrée', sortie: 'Sortie', retour: 'Retour', transfert: 'Transfert', reparation: 'Réparation', retour_reparation: 'Retour rép.', reforme: 'Réforme' },
      detailMovement: null,
    };
  },
  computed: {
    hasActiveFilters() { return !!(this.filters.search || this.filters.movement_type || this.filters.from_date || this.filters.to_date); },
    activeFiltersCount() { return [this.filters.search, this.filters.movement_type, this.filters.from_date, this.filters.to_date].filter(Boolean).length; },
    movementTypeOptions() {
      return [{ value: '', label: 'Tous les types' }, ...Object.entries(this.movementTypes).map(([value,label]) => ({ value, label }))];
    },
  },
  methods: {
    async fetchMovements(url = '/api/stock-movements') {
      this.loading = true;
      try {
        const params = new URLSearchParams();
        Object.entries(this.filters).forEach(([k, v]) => { if (v) params.append(k, v); });
        const page = url ? new URL(url, window.location.origin).searchParams.get('page') : null;
        if (page) params.append('page', page);
        const res = await axios.get('/api/stock-movements?' + params.toString());
        this.movements = res.data.data.data;
        this.pagination = { current_page: res.data.data.current_page, last_page: res.data.data.last_page, total: res.data.data.total, per_page: res.data.data.per_page || 20, prev_page_url: res.data.data.prev_page_url, next_page_url: res.data.data.next_page_url };
      } catch { showToast({ type: 'error', message: 'Erreur de chargement des mouvements.' }); }
      finally { this.loading = false; }
    },
    goToPage(p) { if (!p || !this.pagination || p < 1 || p > this.pagination.last_page) return; this.fetchMovements(`/api/stock-movements?page=${p}`); },
    resetFilters() { this.filters = { search: '', movement_type: '', from_date: '', to_date: '' }; this.fetchMovements(); },
    debouncedSearch() { clearTimeout(this.debounceTimer); this.debounceTimer = setTimeout(() => this.fetchMovements(), 350); },
    setType(t) { this.filters.movement_type = (this.filters.movement_type === t) ? '' : t; this.fetchMovements(); },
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
      } catch { showToast({ type: 'error', message: "Erreur d'export." }); }
      finally { this.exporting = false; }
    },
    formatDate(d) { if (!d) return '—'; return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }); },
    movementLabel(t) { return this.movementTypes[t] || t; },
    movementPill(t) { const m = { entree:'status-approved', sortie:'status-pending', retour:'bg-teal-50 text-teal-700 border-teal-200', transfert:'bg-violet-50 text-violet-700 border-violet-200', reparation:'bg-amber-50 text-amber-700 border-amber-200', retour_reparation:'bg-cyan-50 text-cyan-700 border-cyan-200', reforme:'status-rejected' }; return m[t] || 'status-default'; },
    movementDot(t) { const m = { entree:'dot-approved', sortie:'dot-pending', retour:'bg-teal-500', transfert:'bg-violet-500', reparation:'bg-amber-500', retour_reparation:'bg-cyan-500', reforme:'dot-rejected' }; return m[t] || 'dot-default'; },
  },
  mounted() { this.fetchMovements(); },
};
</script>

<style scoped>
.empty-state{padding:52px 24px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:10px}
.empty-icon{width:52px;height:52px;border-radius:14px;display:grid;place-items:center;background:#f1f5f9;color:#64748b;margin-bottom:4px}
.empty-title{margin:0;font-size:15px;font-weight:600;color:var(--ink)}
.empty-desc{margin:0;font-size:13px;color:var(--ink-3);max-width:340px;line-height:1.5}
.skel{display:inline-block;border-radius:999px;background:linear-gradient(90deg,#eef2f7 25%,#f7f9fb 37%,#eef2f7 63%);background-size:400% 100%;animation:skel 1.2s ease-in-out infinite}
@keyframes skel{0%{background-position:100% 0}100%{background-position:0 0}}
.qty-pill{display:inline-flex;align-items:center;justify-content:center;min-width:28px;height:24px;padding:0 8px;border-radius:999px;background:#f1f5f9;color:#475569;font-size:12px;font-weight:600;font-variant-numeric:tabular-nums}
.action-btn{width:32px;height:32px;display:inline-grid;place-items:center;border-radius:8px;border:1px solid transparent;background:transparent;cursor:pointer;transition:background-color 160ms ease,color 160ms ease}
.action-btn-view{color:#475569}.action-btn-view:hover{background:#f1f5f9;color:#0f172a}
.modal-overlay{position:fixed;inset:0;z-index:60;background:rgba(15,23,42,.42);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:20px}
.modal-panel{width:min(100%,760px);max-height:calc(100vh - 40px);overflow:auto;background:var(--surface);border:1px solid var(--line);border-radius:18px;box-shadow:0 24px 60px rgba(15,23,42,.22)}
.modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:20px 24px;border-bottom:1px solid var(--line)}
.modal-overline{margin:0 0 4px;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-3)}
.modal-title{margin:0;font-size:20px;font-weight:700;color:var(--ink);letter-spacing:-.01em}
.modal-close{width:36px;height:36px;border:0;border-radius:10px;background:transparent;color:var(--ink-3);display:grid;place-items:center;cursor:pointer}
.modal-close:hover{background:#f1f5f9;color:var(--ink)}
.modal-body{padding:22px 24px}.modal-foot{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 24px;border-top:1px solid var(--line);background:#fbfcfd;border-radius:0 0 18px 18px}
.detail-status-row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}.detail-date{font-size:13px;color:var(--ink-3)}
.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 24px}
.detail-label{margin:0 0 5px;font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--ink-3)}
.detail-value{margin:0;font-size:14px;color:var(--ink);line-height:1.5}.detail-block{margin-top:18px}
.detail-value-block{padding:12px 14px;background:#f8fafc;border:1px solid #edf1f5;border-radius:10px}
.mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px}
.modal-fade-enter-active,.modal-fade-leave-active{transition:opacity 200ms ease}
.modal-fade-enter-from,.modal-fade-leave-to{opacity:0}
</style>
