<template>
  <div>
    <div class="card-premium mb-6 overflow-hidden">
      <div class="px-6 py-4 border-b border-gray-100 dark:border-white/10 flex items-center justify-between bg-gray-50/50 dark:bg-slate-900/50">
        <div class="flex items-center gap-2">
          <svg class="w-4 h-4 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
          </svg>
          <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">Filtres</span>
        </div>
      </div>
      <div class="p-5">
        <div class="flex flex-wrap gap-4 items-end">
          <div class="flex-1 min-w-[220px]">
            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Recherche</label>
            <div class="relative">
              <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
              </svg>
              <input type="text" v-model="search" @input="debouncedSearch"
                     placeholder="Nom ou email..."
                     class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 pl-10 pr-3.5 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5 uppercase tracking-wide">Rôle</label>
            <div class="relative">
              <select v-model="roleFilter" @change="fetchUsers()"
                      class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900 pl-3.5 pr-9 py-2.5 text-sm text-gray-800 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition appearance-none">
                <option value="">Tous</option>
                <option value="admin">Admin</option>
                <option value="user">Utilisateur</option>
              </select>
              <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 dark:text-gray-500 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
              </svg>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="card-premium overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-sm min-w-[820px]">
          <thead>
            <tr class="border-b border-gray-100 dark:border-white/10 bg-gray-50/80 dark:bg-slate-900/80">
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">ID</th>
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Login</th>
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nom</th>
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Email</th>
              <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rôle</th>
              <th class="px-4 py-3.5 text-left text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Date création</th>
              <th class="px-4 py-3.5 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100 dark:divide-white/10">
            <tr v-if="loading">
              <td colspan="7" class="py-12">
                <div class="flex items-center justify-center gap-3 text-gray-400 dark:text-gray-500">
                  <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                  </svg>
                  <span class="text-sm">Chargement...</span>
                </div>
              </td>
            </tr>
            <tr v-else-if="users.length === 0">
              <td colspan="7" class="py-12">
                <div class="flex flex-col items-center justify-center text-center">
                  <svg class="w-10 h-10 text-gray-300 dark:text-gray-600 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                  </svg>
                  <p class="text-sm text-gray-400 dark:text-gray-500">Aucun utilisateur trouvé.</p>
                </div>
              </td>
            </tr>
            <tr v-for="user in users" :key="user.id" class="hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
              <td class="px-4 py-3.5 font-mono text-xs text-gray-500 dark:text-gray-400">{{ user.id }}</td>
              <td class="px-4 py-3.5 font-mono text-xs font-medium text-gray-800 dark:text-gray-200">{{ user.login }}</td>
              <td class="px-4 py-3.5 text-sm text-gray-800 dark:text-gray-200">{{ user.name }}</td>
              <td class="px-4 py-3.5 text-sm text-gray-500 dark:text-gray-400">{{ user.email }}</td>
              <td class="px-4 py-3.5 text-center">
                <span :class="roleBadgeClass(user.role)" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold">
                  <span class="w-1.5 h-1.5 rounded-full" :class="roleDot(user.role)"></span>
                  {{ user.role === 'admin' ? 'Admin' : 'Utilisateur' }}
                </span>
              </td>
              <td class="px-4 py-3.5 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ formatDate(user.created_at) }}</td>
              <td class="px-4 py-3.5">
                <div class="flex items-center justify-center gap-2">
                  <button @click="$emit('edit', user)"
                          class="p-2 rounded-xl bg-yellow-50 dark:bg-yellow-900/20 text-yellow-600 dark:text-yellow-400 hover:bg-yellow-100 dark:hover:bg-yellow-900/30 hover:text-yellow-700 dark:hover:text-yellow-300 border border-yellow-200/50 dark:border-yellow-700/30 transition shadow-sm"
                          title="Modifier">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                  </button>
                  <button @click="confirmDelete(user)"
                          class="p-2 rounded-xl bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-900/30 hover:text-red-700 dark:hover:text-red-300 border border-red-200/50 dark:border-red-700/30 transition shadow-sm"
                          title="Supprimer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="pagination" class="px-4 py-3.5 bg-gray-50/50 dark:bg-slate-900/50 border-t border-gray-100 dark:border-white/10 flex flex-wrap items-center justify-between gap-3">
        <span class="text-sm text-gray-500 dark:text-gray-400">
          Page <span class="font-medium text-gray-700 dark:text-gray-300">{{ pagination.current_page }}</span> / {{ pagination.last_page }}
          <span class="mx-1">·</span>
          <span class="font-medium text-gray-700 dark:text-gray-300">{{ pagination.total }}</span> résultats
        </span>
        <div class="flex gap-2">
          <button @click="goToPage(pagination.current_page - 1)" :disabled="!pagination.prev_page_url"
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium rounded-xl border border-gray-200 dark:border-slate-700 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed transition shadow-sm">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Précédent
          </button>
          <button @click="goToPage(pagination.current_page + 1)" :disabled="!pagination.next_page_url"
                  class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium rounded-xl border border-gray-200 dark:border-slate-700 text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 disabled:opacity-40 disabled:cursor-not-allowed transition shadow-sm">
            Suivant
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
          </button>
        </div>
      </div>
    </div>

    <transition name="modal">
      <div v-if="deleteModal" @click.self="deleteModal = false" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div @click.stop class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-100/80 dark:border-white/10 w-full max-w-md overflow-hidden">
          <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-white/10">
            <div class="flex items-center gap-3">
              <div class="flex-shrink-0 w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/30 flex items-center justify-center">
                <svg class="w-5 h-5 text-red-600 dark:text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                </svg>
              </div>
              <div>
                <h3 class="text-lg font-bold text-gray-900 dark:text-gray-100">Confirmer la suppression</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">Cette action est irréversible.</p>
              </div>
            </div>
            <button @click.stop="deleteModal = false" class="p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-all duration-200">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>
          <div class="p-6">
            <p class="text-gray-600 dark:text-gray-400 text-sm">Êtes-vous sûr de vouloir supprimer <strong class="text-gray-900 dark:text-gray-100">{{ deleteTarget?.name }}</strong> ?</p>
          </div>
          <div class="flex justify-end gap-3 px-6 py-4 bg-gray-50/50 dark:bg-slate-900/50 border-t border-gray-100 dark:border-white/10">
            <button @click="deleteModal = false"
                    class="px-4 py-2.5 text-sm font-medium text-gray-600 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-slate-800 rounded-xl transition">Annuler</button>
            <button @click="deleteUser"
                    class="px-4 py-2.5 text-sm font-medium bg-red-600 text-white rounded-xl hover:bg-red-700 shadow-sm transition inline-flex items-center gap-2">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
              Supprimer
            </button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script>
import axios from 'axios';
import { showToast } from '../stores/toast';

export default {
  name: 'UserList',
  emits: ['edit'],
  data() {
    return {
      search: '',
      roleFilter: '',
      users: [],
      pagination: null,
      loading: true,
      deleteModal: false,
      deleteTarget: null,
      debounceTimer: null,
    };
  },
  created() { this.fetchUsers(); },
  methods: {
    async fetchUsers(url = '/api/users') {
      this.loading = true;
      try {
        const params = new URLSearchParams();
        if (this.search) params.append('search', this.search);
        if (this.roleFilter) params.append('role', this.roleFilter);
        const res = await axios.get(url + '?' + params.toString());
        this.users = res.data.data.data;
        this.pagination = {
          current_page: res.data.data.current_page,
          last_page: res.data.data.last_page,
          total: res.data.data.total,
          prev_page_url: res.data.data.prev_page_url,
          next_page_url: res.data.data.next_page_url,
        };
      } catch { showToast({ type: 'error', message: 'Erreur de chargement.' }); }
      finally { this.loading = false; }
    },
    roleBadgeClass(role) {
      // Sobre : pastille neutre pour tous, le point distingue admin (bleu) / utilisateur.
      return 'bg-slate-100 dark:bg-white/5 text-slate-600 dark:text-slate-300';
    },
    roleDot(role) {
      return role === 'admin' ? 'bg-blue-500' : 'bg-gray-400';
    },
    debouncedSearch() {
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => this.fetchUsers(), 300);
    },
    goToPage(page) { if (page) this.fetchUsers(`/api/users?page=${page}`); },
    formatDate(d) { return d ? new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '-'; },
    confirmDelete(user) { this.deleteTarget = user; this.deleteModal = true; },
    async deleteUser() {
      try {
        await axios.delete(`/api/users/${this.deleteTarget.id}`);
        showToast({ type: 'success', message: 'Utilisateur supprimé.' });
        this.deleteModal = false;
        this.fetchUsers();
      } catch { showToast({ type: 'error', message: 'Erreur lors de la suppression.' }); }
    },
  },
};
</script>
