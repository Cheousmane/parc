<template>
  <Teleport to="body">
    <transition name="cmd">
      <div v-if="open" class="cmd-overlay" @mousedown.self="close">
        <div class="cmd-panel" role="dialog" aria-modal="true" aria-label="Palette de commandes">
          <div class="cmd-input-row">
            <svg class="w-[18px] h-[18px] shrink-0" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
            </svg>
            <input ref="input" v-model="query" class="cmd-input" type="text" placeholder="Rechercher une page, une action, un équipement…"
              aria-label="Rechercher" @keydown="onKey" />
            <span v-if="loading" class="cmd-spinner" aria-hidden="true"></span>
            <kbd class="mono text-[10px] px-1.5 py-0.5 rounded border hidden sm:inline-flex" style="color: var(--ink-3); border-color: var(--line)">Échap</kbd>
          </div>

          <div class="cmd-list" role="listbox" aria-label="Résultats">
            <template v-if="filtered.length">
              <template v-for="(item, i) in filtered" :key="item.id">
                <p v-if="i === 0 || filtered[i - 1].group !== item.group" class="cmd-group-label">{{ item.group }}</p>
                <button type="button" role="option" :aria-selected="i === activeIndex ? 'true' : 'false'"
                  :data-active="i === activeIndex ? 'true' : 'false'" class="cmd-item"
                  @mouseenter="activeIndex = i" @click="choose(item)">
                  <span class="cmd-item-icon" v-html="item.icon"></span>
                  <span class="min-w-0 flex-1">
                    <span class="block truncate">{{ item.label }}</span>
                    <span v-if="item.meta" class="block truncate text-[10.5px]" style="color: var(--ink-3)">{{ item.meta }}</span>
                  </span>
                  <span v-if="item.badge" class="cmd-item-badge">{{ item.badge }}</span>
                </button>
              </template>
            </template>
            <div v-else-if="loading" class="px-3 py-8 text-center text-[13px]" style="color: var(--ink-3)">
              Recherche en cours…
            </div>
            <div v-else class="px-3 py-8 text-center">
              <p class="text-[13px] font-medium" style="color: var(--ink)">Aucun résultat</p>
              <p class="text-[11.5px] mt-1" style="color: var(--ink-3)">Essayez un nom d'équipement, un n° de série, une page ou une action.</p>
            </div>
          </div>

          <div class="flex items-center justify-between gap-3 px-3 py-2 border-t text-[11px]" style="border-color: var(--line); color: var(--ink-3)">
            <span class="hidden sm:inline"><kbd class="mono">↑ ↓</kbd> naviguer · <kbd class="mono">Entrée</kbd> ouvrir</span>
            <span class="truncate">{{ footerHint }}</span>
          </div>
        </div>
      </div>
    </transition>
  </Teleport>
</template>

<script>
import axios from 'axios';
import { router } from '@inertiajs/vue3';

const I = (d) => `<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="${d}"/></svg>`;

export default {
  name: 'CommandPalette',
  props: {
    open: { type: Boolean, default: false },
  },
  emits: ['close'],
  data() {
    return {
      query: '',
      activeIndex: 0,
      loading: false,
      remoteResults: [],
      searchTimer: null,
      searchController: null,
      searchSeq: 0,
    };
  },
  computed: {
    userRole() {
      return this.$page?.props?.auth?.role || 'user';
    },
    isAdmin() {
      return this.userRole === 'admin';
    },
    pages() {
      const items = [
        { id: 'p-dashboard', group: 'Pages', label: 'Tableau de bord', href: '/dashboard', icon: I('M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6') },
        { id: 'p-changes', group: 'Pages', label: 'Changements', href: '/changements', icon: I('M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4') },
        { id: 'p-stock', group: 'Pages', label: 'Vue stock', href: '/stock', icon: I('M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4') },
        { id: 'p-items', group: 'Pages', label: 'Équipements', href: '/stock/items', icon: I('M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2') },
        { id: 'p-moves', group: 'Pages', label: 'Mouvements de stock', href: '/stock/mouvements', icon: I('M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4') },
        { id: 'p-audit', group: 'Pages', label: "Journal d'audit", href: '/stock/audit', icon: I('M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z') },
        { id: 'p-reports', group: 'Pages', label: 'Rapports & exports', href: '/rapports', icon: I('M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z') },
        { id: 'p-users', group: 'Pages', label: 'Utilisateurs', href: '/utilisateurs', icon: I('M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z'), adminOnly: true },
        { id: 'p-refs', group: 'Pages', label: 'Référentiels', href: '/stock/references', icon: I('M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4'), adminOnly: true },
        { id: 'p-settings', group: 'Pages', label: 'Paramètres', href: '/parametres', icon: I('M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.378.378l1.595 1.95a1.125 1.125 0 01-.133 1.467l-1.03 1.03c-.22.22-.337.533-.302.856l.148 1.372c.057.53-.422.974-.95.932l-1.377-.157a1.125 1.125 0 01-.936-.61l-.633-1.233a1.125 1.125 0 00-1.59-.394l-1.088.726a1.125 1.125 0 01-1.39-.034l-1.594-1.346a1.125 1.125 0 01-.034-1.39l.647-.97a1.125 1.125 0 00-.394-1.59l-1.233-.633a1.125 1.125 0 01-.61-.936L9.594 3.94zM15 12a3 3 0 11-6 0 3 3 0 016 0z') },
      ];
      return this.isAdmin ? items : items.filter((i) => !i.adminOnly);
    },
    actions() {
      const items = [
        { id: 'a-new-item', group: 'Actions', label: 'Nouvel équipement', href: '/stock/items/create', icon: I('M12 4v16m8-8H4'), adminOnly: true },
        { id: 'a-new-change', group: 'Actions', label: 'Nouveau changement', href: '/changements/creer', icon: I('M12 4v16m8-8H4'), adminOnly: true },
        { id: 'a-new-move', group: 'Actions', label: 'Enregistrer un mouvement', href: '/stock/mouvements', icon: I('M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4') },
        { id: 'a-export', group: 'Actions', label: 'Exporter des rapports', href: '/rapports', icon: I('M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z') },
      ];
      return this.isAdmin ? items : items.filter((i) => !i.adminOnly);
    },
    normalized() {
      return this.query.trim().toLowerCase();
    },
    footerHint() {
      if (this.loading) return 'Recherche en cours…';
      if (this.normalized.length >= 2) return `${this.filtered.length} résultat(s)`;
      return 'Tapez pour rechercher un équipement, un changement…';
    },
    filtered() {
      const q = this.normalized;
      const norm = (s) => String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
      const match = (item) => !q || norm(item.label).includes(norm(q)) || norm(item.group).includes(norm(q)) || norm(item.meta).includes(norm(q));

      const staticItems = [...this.pages.filter(match), ...this.actions.filter(match)];
      const remote = this.remoteResults.filter(match);
      const list = [...staticItems, ...remote];

      if (q) {
        list.push({
          id: 'search-items',
          group: 'Recherche',
          label: `Voir tous les résultats équipements pour « ${this.query.trim()} »`,
          href: '/stock/items?search=' + encodeURIComponent(this.query.trim()),
          icon: I('M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z'),
        });
      }
      return list;
    },
  },
  watch: {
    open(val) {
      if (val) {
        this.query = '';
        this.activeIndex = 0;
        this.remoteResults = [];
        this.loading = false;
        this.$nextTick(() => this.$refs.input?.focus());
      } else {
        this.cancelSearch();
      }
    },
    query() {
      this.activeIndex = 0;
      this.scheduleSearch();
    },
    filtered() {
      if (this.activeIndex > this.filtered.length - 1) this.activeIndex = Math.max(0, this.filtered.length - 1);
    },
  },
  beforeUnmount() {
    this.cancelSearch();
  },
  methods: {
    close() { this.$emit('close'); },
    choose(item) {
      if (!item) return;
      this.close();
      router.visit(item.href);
    },
    onKey(e) {
      const n = this.filtered.length;
      if (e.key === 'Escape') { e.preventDefault(); this.close(); return; }
      if (e.key === 'ArrowDown') { e.preventDefault(); if (n) this.activeIndex = (this.activeIndex + 1) % n; return; }
      if (e.key === 'ArrowUp') { e.preventDefault(); if (n) this.activeIndex = (this.activeIndex - 1 + n) % n; return; }
      if (e.key === 'Enter') { e.preventDefault(); this.choose(this.filtered[this.activeIndex]); }
    },
    scheduleSearch() {
      clearTimeout(this.searchTimer);
      const q = this.query.trim();
      if (q.length < 2) {
        this.cancelSearch(false);
        this.remoteResults = [];
        this.loading = false;
        return;
      }
      this.loading = true;
      this.searchTimer = setTimeout(() => this.runSearch(q), 280);
    },
    cancelSearch(resetLoading = true) {
      clearTimeout(this.searchTimer);
      this.searchTimer = null;
      if (this.searchController) {
        this.searchController.abort();
        this.searchController = null;
      }
      if (resetLoading) this.loading = false;
    },
    async runSearch(query) {
      const seq = ++this.searchSeq;
      this.cancelSearch(false);
      this.searchController = typeof AbortController !== 'undefined' ? new AbortController() : null;
      const signal = this.searchController?.signal;
      const q = query.trim();
      try {
        const requests = [
          axios.get('/api/items', { params: { search: q, per_page: 5 }, signal }).then((r) => ({ type: 'items', data: r.data })),
          axios.get('/api/equipment-changes', { params: { search: q, per_page: 5 }, signal }).then((r) => ({ type: 'changes', data: r.data })),
        ];
        if (this.isAdmin) {
          requests.push(axios.get('/api/users', { params: { search: q, per_page: 5 }, signal }).then((r) => ({ type: 'users', data: r.data })));
        }
        const settled = await Promise.allSettled(requests);
        if (seq !== this.searchSeq || this.normalized !== q.toLowerCase()) return;
        const next = [];
        for (const res of settled) {
          if (res.status !== 'fulfilled') continue;
          const payload = res.value.data;
          const rows = Array.isArray(payload?.data) ? payload.data : (Array.isArray(payload) ? payload : []);
          if (res.value.type === 'items') {
            rows.slice(0, 5).forEach((item) => {
              next.push({
                id: `item-${item.id}`,
                group: 'Équipements',
                label: item.name || `Équipement #${item.id}`,
                meta: [item.serial_number, item.category?.name || item.category_name, item.location?.name || item.location_name, item.status].filter(Boolean).join(' · '),
                href: `/stock/items?open=${item.id}`,
                icon: I('M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2'),
              });
            });
          } else if (res.value.type === 'changes') {
            rows.slice(0, 5).forEach((c) => {
              next.push({
                id: `change-${c.id}`,
                group: 'Changements',
                label: c.equipment_name || `Changement #${c.id}`,
                meta: [c.changed_by, c.location, c.status].filter(Boolean).join(' · '),
                href: '/changements?search=' + encodeURIComponent(c.equipment_name || c.serial_number || q),
                icon: I('M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'),
              });
            });
          } else if (res.value.type === 'users') {
            rows.slice(0, 5).forEach((u) => {
              next.push({
                id: `user-${u.id}`,
                group: 'Utilisateurs',
                label: u.name || u.login || `Utilisateur #${u.id}`,
                meta: [u.login, u.email, u.role].filter(Boolean).join(' · '),
                href: '/utilisateurs?search=' + encodeURIComponent(u.name || u.login || ''),
                icon: I('M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'),
              });
            });
          }
        }
        this.remoteResults = next;
      } catch (e) {
        if (e?.name === 'CanceledError' || e?.code === 'ERR_CANCELED') return;
        if (seq === this.searchSeq) this.remoteResults = [];
      } finally {
        if (seq === this.searchSeq) this.loading = false;
      }
    },
  },
};
</script>

<style scoped>
.cmd-enter-active { transition: opacity .18s cubic-bezier(0.23, 1, 0.32, 1); }
.cmd-leave-active { transition: opacity .12s ease-out; }
.cmd-enter-from, .cmd-leave-to { opacity: 0; }
.cmd-enter-active .cmd-panel { animation: cmd-in .18s cubic-bezier(0.23, 1, 0.32, 1); }
@keyframes cmd-in { from { opacity: 0; transform: translateY(-6px) scale(.99); } to { opacity: 1; transform: none; } }
@media (prefers-reduced-motion: reduce) { .cmd-enter-active, .cmd-leave-active, .cmd-enter-active .cmd-panel { animation-duration: .01ms !important; transition-duration: .01ms !important; } }

.cmd-item-icon {
  width: 20px;
  height: 20px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  color: var(--ink-3);
}
.cmd-item[data-active="true"] .cmd-item-icon { color: var(--brand); }
.cmd-item-badge {
  font-size: 10px;
  font-weight: 600;
  padding: 2px 6px;
  border-radius: 999px;
  background: var(--surface-2);
  color: var(--ink-3);
  flex-shrink: 0;
}
.cmd-spinner {
  width: 14px;
  height: 14px;
  border: 2px solid var(--line);
  border-top-color: var(--brand);
  border-radius: 999px;
  animation: cmd-spin .7s linear infinite;
  flex-shrink: 0;
}
@keyframes cmd-spin { to { transform: rotate(360deg); } }
</style>
