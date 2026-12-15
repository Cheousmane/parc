<template>
  <Head><title>Journal d'audit — Gestion de Stock</title></Head>
  <app-layout>
    <template #header>
      <button @click="$inertia.visit('/stock')" class="grid place-items-center w-9 h-9 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-800 dark:hover:text-slate-100 transition" title="Retour" aria-label="Retour">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m7-7l-7 7 7 7"/></svg>
      </button>
    </template>

    <div class="lp-head">
      <div>
        <p class="lp-overline">Analyse</p>
        <div class="lp-title-row">
          <h1 class="lp-title">Journal d'audit</h1>
          <span class="lp-count">{{ pagination ? pagination.total : 0 }}</span>
        </div>
        <p class="lp-desc">Tracez les actions réalisées sur le parc et le stock.</p>
      </div>
    </div>

    <div class="lp-panel" style="position:relative;z-index:5">
      <div class="lp-panel-head">
        <div class="lp-panel-title">
          <svg class="w-4 h-4" style="color:var(--ink-3)" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
          Filtres
        </div>
        <button @click="resetFilters" class="text-[12px] font-medium" style="color:var(--ink-3)">Réinitialiser</button>
      </div>
      <div class="lp-filters lp-filters-4">
        <div>
          <label class="lp-label">Événement</label>
          <AppSelect
            :modelValue="filters.event"
            @update:modelValue="val => { filters.event = val; fetchLogs(); }"
            :options="eventOptions"
            placeholder="Tous les événements"
          />
        </div>
        <div>
          <label class="lp-label">Date de début</label>
          <input type="date" v-model="filters.from_date" @change="fetchLogs()" class="lp-input" />
        </div>
        <div>
          <label class="lp-label">Date de fin</label>
          <input type="date" v-model="filters.to_date" @change="fetchLogs()" class="lp-input" />
        </div>
        <div style="display:flex;align-items:flex-end">
          <div style="font-size:12px;color:var(--ink-3);padding-bottom:10px"><strong style="color:var(--ink)">{{ pagination ? pagination.total : 0 }}</strong> résultat{{ (pagination?.total||0) > 1 ? 's' : '' }}</div>
        </div>
      </div>
    </div>

    <div class="lp-panel" style="overflow:hidden;margin-bottom:0">
      <div class="lp-table-wrap">
        <table class="lp-table" style="min-width:980px">
          <thead>
            <tr>
              <th>Date</th>
              <th>Événement</th>
              <th>Type</th>
              <th>ID entité</th>
              <th>Par</th>
              <th>IP</th>
              <th style="text-align:right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="loading" v-for="n in 6" :key="'s'+n"><td v-for="c in 7" :key="c"><span class="skel" style="width:80%;height:10px;display:inline-block"></span></td></tr>
            <tr v-else-if="!logs.length">
              <td colspan="7">
                <div class="empty-state">
                  <div class="empty-icon"><svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg></div>
                  <p class="empty-title">Aucune entrée d'audit</p>
                  <p class="empty-desc">Les actions réalisées sur l'application apparaîtront ici.</p>
                </div>
              </td>
            </tr>
            <tr v-for="log in logs" :key="log.id" class="data-row">
              <td style="white-space:nowrap;font-variant-numeric:tabular-nums">{{ formatDate(log.created_at) }}</td>
              <td><span class="lp-pill" :class="eventPill(log.event)"><span class="lp-pill-dot" :class="eventDot(log.event)"></span>{{ eventLabel(log.event) }}</span></td>
              <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;color:var(--ink-3)">{{ shortClass(log.auditable_type) }}</td>
              <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;color:var(--ink-3)">{{ log.auditable_id }}</td>
              <td style="color:var(--ink);font-weight:500">{{ log.performed_by || 'Système' }}</td>
              <td style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px;color:var(--ink-3)">{{ log.ip_address || '—' }}</td>
              <td style="text-align:right">
                <button @click="showDetail(log)" class="action-btn action-btn-view" style="opacity:1" title="Voir les détails" aria-label="Voir les détails">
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
            <button @click="goToPage((pagination?.current_page||1) - 1)" :disabled="!pagination?.prev_page_url || loading" class="btn btn-secondary btn-sm" style="min-height:36px">Précédent</button>
            <button @click="goToPage((pagination?.current_page||1) + 1)" :disabled="!pagination?.next_page_url || loading" class="btn btn-secondary btn-sm" style="min-height:36px">Suivant</button>
          </div>
        </div>
      </div>
    </div>

    <transition name="modal-fade">
      <div v-if="detailLog" @click.self="detailLog = null" class="modal-overlay" role="dialog" aria-modal="true">
        <div class="modal-panel" style="max-width:620px">
          <div class="modal-head">
            <div>
              <p class="modal-overline">Audit #{{ detailLog.id }}</p>
              <h2 class="modal-title">{{ eventLabel(detailLog.event) }}</h2>
            </div>
            <button @click="detailLog = null" class="modal-close" aria-label="Fermer"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg></button>
          </div>
          <div class="modal-body">
            <div class="detail-grid">
              <div class="detail-field"><p class="detail-label">Date</p><p class="detail-value">{{ formatDate(detailLog.created_at) }}</p></div>
              <div class="detail-field"><p class="detail-label">Événement</p><p class="detail-value"><span class="lp-pill" :class="eventPill(detailLog.event)"><span class="lp-pill-dot" :class="eventDot(detailLog.event)"></span>{{ eventLabel(detailLog.event) }}</span></p></div>
              <div class="detail-field"><p class="detail-label">Type</p><p class="detail-value mono">{{ detailLog.auditable_type }}</p></div>
              <div class="detail-field"><p class="detail-label">ID entité</p><p class="detail-value mono">{{ detailLog.auditable_id }}</p></div>
              <div class="detail-field"><p class="detail-label">Par</p><p class="detail-value">{{ detailLog.performed_by || 'Système' }}</p></div>
              <div class="detail-field"><p class="detail-label">IP</p><p class="detail-value mono">{{ detailLog.ip_address || '—' }}</p></div>
            </div>
            <div v-if="detailLog.old_values" class="detail-block"><p class="detail-label">Anciennes valeurs</p><pre class="detail-value detail-value-block mono" style="overflow:auto;max-height:180px;font-size:11px">{{ JSON.stringify(detailLog.old_values, null, 2) }}</pre></div>
            <div v-if="detailLog.new_values" class="detail-block"><p class="detail-label">Nouvelles valeurs</p><pre class="detail-value detail-value-block mono" style="overflow:auto;max-height:180px;font-size:11px">{{ JSON.stringify(detailLog.new_values, null, 2) }}</pre></div>
          </div>
          <div class="modal-foot"><div></div><button @click="detailLog = null" class="btn btn-secondary">Fermer</button></div>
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
      logs: [],
      pagination: null,
      loading: true,
      filters: { event: '', from_date: '', to_date: '' },
      events: ['created', 'updated', 'deleted', 'assigned', 'unassigned', 'status_changed', 'movement'],
      detailLog: null,
    };
  },
  computed: {
    eventOptions() {
      return [{ value: '', label: 'Tous les événements' }, ...this.events.map(ev => ({ value: ev, label: this.eventLabel(ev) }))];
    },
  },
  methods: {
    async fetchLogs(url = '/api/audit-logs') {
      this.loading = true;
      try {
        const params = new URLSearchParams();
        Object.entries(this.filters).forEach(([k, v]) => { if (v) params.append(k, v); });
        const page = url ? new URL(url, window.location.origin).searchParams.get('page') : null;
        if (page) params.append('page', page);
        const res = await axios.get('/api/audit-logs?' + params.toString());
        this.logs = res.data.data.data;
        this.pagination = { current_page: res.data.data.current_page, last_page: res.data.data.last_page, total: res.data.data.total, per_page: res.data.data.per_page || 20, prev_page_url: res.data.data.prev_page_url, next_page_url: res.data.data.next_page_url };
      } catch { showToast({ type: 'error', message: "Erreur de chargement de l'audit." }); }
      finally { this.loading = false; }
    },
    goToPage(p) { if (!p || !this.pagination || p < 1 || p > this.pagination.last_page) return; this.fetchLogs(`/api/audit-logs?page=${p}`); },
    resetFilters() { this.filters = { event: '', from_date: '', to_date: '' }; this.fetchLogs(); },
    showDetail(log) { this.detailLog = log; },
    formatDate(d) { if (!d) return '—'; return new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }); },
    shortClass(cls) { return cls?.split('\\').pop() || '—'; },
    eventLabel(e) { const m = { created: 'Création', updated: 'Modification', deleted: 'Suppression', assigned: 'Affectation', unassigned: 'Libération', status_changed: 'Changement statut', movement: 'Mouvement' }; return m[e] || e; },
    eventPill(e) { const m = { created:'status-approved', updated:'bg-blue-50 text-blue-700 border-blue-200', deleted:'status-rejected', assigned:'bg-violet-50 text-violet-700 border-violet-200', unassigned:'status-pending', status_changed:'bg-amber-50 text-amber-700 border-amber-200', movement:'bg-cyan-50 text-cyan-700 border-cyan-200' }; return m[e] || 'status-default'; },
    eventDot(e) { const m = { created:'dot-approved', updated:'bg-blue-500', deleted:'dot-rejected', assigned:'bg-violet-500', unassigned:'dot-pending', status_changed:'bg-amber-500', movement:'bg-cyan-500' }; return m[e] || 'dot-default'; },
  },
  mounted() { this.fetchLogs(); },
};
</script>

<style scoped>
.empty-state{padding:52px 24px;text-align:center;display:flex;flex-direction:column;align-items:center;gap:10px}
.empty-icon{width:52px;height:52px;border-radius:14px;display:grid;place-items:center;background:#f1f5f9;color:#64748b;margin-bottom:4px}
.empty-title{margin:0;font-size:15px;font-weight:600;color:var(--ink)}.empty-desc{margin:0;font-size:13px;color:var(--ink-3);max-width:340px;line-height:1.5}
.skel{border-radius:999px;background:linear-gradient(90deg,#eef2f7 25%,#f7f9fb 37%,#eef2f7 63%);background-size:400% 100%;animation:skel 1.2s ease-in-out infinite}
@keyframes skel{0%{background-position:100% 0}100%{background-position:0 0}}
.action-btn{width:32px;height:32px;display:inline-grid;place-items:center;border-radius:8px;border:1px solid transparent;background:transparent;cursor:pointer;transition:background-color 160ms ease,color 160ms ease}
.action-btn-view{color:#475569}.action-btn-view:hover{background:#f1f5f9;color:#0f172a}
.modal-overlay{position:fixed;inset:0;z-index:60;background:rgba(15,23,42,.42);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:20px}
.modal-panel{width:min(100%,760px);max-height:calc(100vh - 40px);overflow:auto;background:var(--surface);border:1px solid var(--line);border-radius:18px;box-shadow:0 24px 60px rgba(15,23,42,.22)}
.modal-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:20px 24px;border-bottom:1px solid var(--line)}
.modal-overline{margin:0 0 4px;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--ink-3)}
.modal-title{margin:0;font-size:20px;font-weight:700;color:var(--ink);letter-spacing:-.01em}
.modal-close{width:36px;height:36px;border:0;border-radius:10px;background:transparent;color:var(--ink-3);display:grid;place-items:center;cursor:pointer}.modal-close:hover{background:#f1f5f9;color:var(--ink)}
.modal-body{padding:22px 24px}.modal-foot{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 24px;border-top:1px solid var(--line);background:#fbfcfd;border-radius:0 0 18px 18px}
.detail-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px 24px}.detail-label{margin:0 0 5px;font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--ink-3)}
.detail-value{margin:0;font-size:14px;color:var(--ink);line-height:1.5}.detail-block{margin-top:18px}.detail-value-block{padding:12px 14px;background:#f8fafc;border:1px solid #edf1f5;border-radius:10px}
.mono{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px}
.modal-fade-enter-active,.modal-fade-leave-active{transition:opacity 200ms ease}.modal-fade-enter-from,.modal-fade-leave-to{opacity:0}
</style>
