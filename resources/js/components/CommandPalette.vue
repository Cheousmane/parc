<template>
  <Teleport to="body">
    <transition name="cmd">
      <div v-if="open" class="cmd-overlay" @mousedown.self="close">
        <div class="cmd-panel" role="dialog" aria-modal="true" aria-label="Palette de commandes">
          <div class="cmd-input-row">
            <svg class="w-[18px] h-[18px] shrink-0" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
            </svg>
            <input ref="input" v-model="query" class="cmd-input" type="text" placeholder="Rechercher une page, une action, un équipement…"
              aria-label="Rechercher" @keydown="onKey" />
            <kbd class="mono text-[10px] px-1.5 py-0.5 rounded border" style="color: var(--ink-3); border-color: var(--line)">Échap</kbd>
          </div>

          <div class="cmd-list" role="listbox" aria-label="Résultats">
            <template v-if="filtered.length">
              <template v-for="(item, i) in filtered" :key="item.id">
                <p v-if="i === 0 || filtered[i - 1].group !== item.group" class="cmd-group-label">{{ item.group }}</p>
                <button type="button" role="option" :aria-selected="i === activeIndex ? 'true' : 'false'"
                  :data-active="i === activeIndex ? 'true' : 'false'" class="cmd-item"
                  @mouseenter="activeIndex = i" @click="choose(item)">
                  <span class="grid place-items-center w-5 h-5 shrink-0" v-html="item.icon"></span>
                  <span class="truncate">{{ item.label }}</span>
                </button>
              </template>
            </template>
            <p v-else class="px-3 py-6 text-center text-[13px]" style="color: var(--ink-3)">Aucun résultat.</p>
          </div>

          <div class="flex items-center justify-between px-3 py-2 border-t text-[11px]" style="border-color: var(--line); color: var(--ink-3)">
            <span><kbd class="mono">↑ ↓</kbd> naviguer · <kbd class="mono">Entrée</kbd> ouvrir</span>
            <span>Recherche globale</span>
          </div>
        </div>
      </div>
    </transition>
  </Teleport>
</template>

<script>
import { router } from '@inertiajs/vue3';

const I = (d) => `<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="${d}"/></svg>`;

export default {
  name: 'CommandPalette',
  props: {
    open: { type: Boolean, default: false },
  },
  emits: ['close'],
  data() {
    return { query: '', activeIndex: 0 };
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
    filtered() {
      const q = this.normalized;
      const norm = (s) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
      const match = (item) => !q || norm(item.label).includes(norm(q)) || norm(item.group).includes(norm(q));
      const list = [...this.pages.filter(match), ...this.actions.filter(match)];
      if (q) {
        list.push({
          id: 'search-items',
          group: 'Recherche',
          label: `Rechercher « ${this.query.trim()} » dans les équipements`,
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
        this.$nextTick(() => this.$refs.input?.focus());
      }
    },
    filtered() {
      if (this.activeIndex > this.filtered.length - 1) this.activeIndex = Math.max(0, this.filtered.length - 1);
    },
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
</style>
