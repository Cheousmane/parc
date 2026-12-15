<template>
  <div class="flex flex-col gap-4">
    <!-- Filtres -->
    <section class="card dash-filterbar" aria-label="Filtres des utilisateurs">
      <div class="sm:col-span-2">
        <BaseInput
          v-model="search"
          label="Recherche"
          placeholder="Nom, login ou e-mail…"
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
        v-model="roleFilter"
        label="Rôle"
        :options="roleOptions"
        placeholder="Tous les rôles"
        @update:model-value="fetchUsers()"
      />

      <div class="flex items-end">
        <BaseButton
          variant="secondary"
          class="w-full"
          title="Réinitialiser les filtres"
          @click="resetFilters"
        >
          <svg fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
          </svg>
          Réinitialiser
        </BaseButton>
      </div>
    </section>

    <!-- Tableau -->
    <section class="card overflow-hidden">
      <div class="overflow-x-auto">
        <table class="table-modern min-w-[880px]">
          <thead>
            <tr>
              <th>ID</th>
              <th>Login</th>
              <th>Nom</th>
              <th>E-mail</th>
              <th style="text-align:center">Rôle</th>
              <th>Date création</th>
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

            <tr v-else-if="!users.length">
              <td colspan="7" class="!py-0">
                <BaseEmptyState
                  title="Aucun utilisateur trouvé"
                  description="Ajustez votre recherche ou créez un nouveau compte utilisateur."
                >
                  <template #icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                  </template>
                  <template #action>
                    <BaseButton variant="secondary" size="sm" @click="resetFilters">Réinitialiser les filtres</BaseButton>
                  </template>
                </BaseEmptyState>
              </td>
            </tr>

            <tr v-for="user in users" :key="user.id">
              <td class="font-mono text-xs whitespace-nowrap" style="color: var(--ink-3)">{{ user.id }}</td>
              <td class="font-mono text-xs font-semibold whitespace-nowrap" style="color: var(--ink)">{{ user.login }}</td>
              <td>
                <div class="flex items-center gap-2.5 min-w-0">
                  <span class="user-avatar" aria-hidden="true">{{ initials(user.name) }}</span>
                  <span class="truncate font-medium" style="color: var(--ink)">{{ user.name }}</span>
                </div>
              </td>
              <td class="truncate" style="color: var(--ink-2)">{{ user.email || '—' }}</td>
              <td style="text-align:center">
                <BaseBadge :variant="user.role === 'admin' ? 'brand' : 'neutral'" dot>
                  {{ user.role === 'admin' ? 'Admin' : 'Utilisateur' }}
                </BaseBadge>
              </td>
              <td class="whitespace-nowrap" style="color: var(--ink-2)">{{ formatDate(user.created_at) }}</td>
              <td>
                <div class="flex items-center justify-end gap-1">
                  <button
                    type="button"
                    class="icon-btn icon-btn-sm"
                    title="Modifier"
                    aria-label="Modifier l'utilisateur"
                    @click="$emit('edit', user)"
                  >
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                  </button>
                  <button
                    type="button"
                    class="icon-btn icon-btn-sm"
                    title="Supprimer"
                    aria-label="Supprimer l'utilisateur"
                    @click="confirmDelete(user)"
                  >
                    <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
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

    <!-- Confirmation de suppression -->
    <BaseModal
      :model-value="deleteModal"
      title="Confirmer la suppression"
      subtitle="Cette action est irréversible."
      size="sm"
      @update:model-value="deleteModal = $event"
    >
      <div class="flex items-start gap-3">
        <span class="delete-icon" aria-hidden="true">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
          </svg>
        </span>
        <p class="m-0 text-sm leading-relaxed" style="color: var(--ink-2)">
          Êtes-vous sûr de vouloir supprimer le compte
          <strong style="color: var(--ink)">{{ deleteTarget?.name }}</strong>
          <span v-if="deleteTarget?.login" class="mono text-xs" style="color: var(--ink-3)">{{ '@' + deleteTarget.login }}</span> ?
          Cette action est définitive.
        </p>
      </div>

      <template #footer>
        <BaseButton variant="secondary" :disabled="deleting" @click="deleteModal = false">Annuler</BaseButton>
        <BaseButton variant="danger" :loading="deleting" @click="deleteUser">
          {{ deleting ? 'Suppression…' : 'Supprimer' }}
        </BaseButton>
      </template>
    </BaseModal>
  </div>
</template>

<script>
import axios from 'axios';
import { showToast } from '../stores/toast';
import BaseInput from './ui/BaseInput.vue';
import BaseSelect from './ui/BaseSelect.vue';
import BaseButton from './ui/BaseButton.vue';
import BaseBadge from './ui/BaseBadge.vue';
import BaseModal from './ui/BaseModal.vue';
import BaseSkeleton from './ui/BaseSkeleton.vue';
import BaseEmptyState from './ui/BaseEmptyState.vue';
import BasePagination from './ui/BasePagination.vue';

export default {
  name: 'UserList',
  components: {
    BaseInput, BaseSelect, BaseButton, BaseBadge, BaseModal,
    BaseSkeleton, BaseEmptyState, BasePagination,
  },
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
      deleting: false,
      debounceTimer: null,
      roleOptions: [
        { value: '', label: 'Tous les rôles' },
        { value: 'admin', label: 'Admin' },
        { value: 'user', label: 'Utilisateur' },
      ],
      skeletonWidths: ['42%', '78%', '60%', '52%', '30%', '64%', '46%'],
    };
  },
  created() { this.fetchUsers(); },
  beforeUnmount() { clearTimeout(this.debounceTimer); },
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
          per_page: res.data.data.per_page || 20,
          prev_page_url: res.data.data.prev_page_url,
          next_page_url: res.data.data.next_page_url,
        };
      } catch { showToast({ type: 'error', message: 'Erreur de chargement.' }); }
      finally { this.loading = false; }
    },
    debouncedSearch() {
      clearTimeout(this.debounceTimer);
      this.debounceTimer = setTimeout(() => this.fetchUsers(), 300);
    },
    resetFilters() {
      this.search = '';
      this.roleFilter = '';
      this.fetchUsers();
    },
    goToPage(page) {
      if (!page) return;
      this.fetchUsers(`/api/users?page=${page}`);
    },
    initials(name) {
      const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
      if (!parts.length) return '?';
      const first = parts[0][0] || '';
      const last = parts.length > 1 ? parts[parts.length - 1][0] : (parts[0][1] || '');
      return (first + last).toUpperCase();
    },
    formatDate(d) {
      return d ? new Date(d).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' }) : '—';
    },
    confirmDelete(user) {
      this.deleteTarget = user;
      this.deleteModal = true;
    },
    async deleteUser() {
      if (this.deleting) return;
      this.deleting = true;
      try {
        await axios.delete(`/api/users/${this.deleteTarget.id}`);
        showToast({ type: 'success', message: 'Utilisateur supprimé.' });
        this.deleteModal = false;
        this.deleteTarget = null;
        this.fetchUsers();
      } catch { showToast({ type: 'error', message: 'Erreur lors de la suppression.' }); }
      finally { this.deleting = false; }
    },
  },
};
</script>

<style scoped>
.user-avatar {
  width: 26px;
  height: 26px;
  border-radius: 8px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--brand-soft);
  color: var(--brand);
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: .02em;
}
.delete-icon {
  width: 38px;
  height: 38px;
  border-radius: 11px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  background: var(--danger-soft);
  color: var(--danger);
}
</style>
