<template>
  <Head><title>Utilisateurs — Gestion Parc Informatique CALLME MALI</title></Head>
  <app-layout>
    <div class="dash-page">
      <!-- En-tête -->
      <header class="dash-head">
        <div class="min-w-0">
          <p class="dash-overline">Administration</p>
          <h1 class="dash-title">Utilisateurs</h1>
          <p class="dash-subtitle">
            Gérez les comptes d'accès à l'application, leurs rôles et leurs identifiants de connexion.
          </p>
        </div>
        <div class="dash-head-actions">
          <BaseButton variant="primary" @click="openCreateModal">
            <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
            </svg>
            Nouvel utilisateur
          </BaseButton>
        </div>
      </header>

      <UserList ref="userList" @edit="openEditModal" />
    </div>

    <!-- Modale création / édition -->
    <BaseModal
      :model-value="showModal"
      :title="modalTitle"
      :subtitle="modalSubtitle"
      size="lg"
      @update:model-value="onModalToggle"
    >
      <UserForm :user="editingUser" @saved="onUserSaved" />
    </BaseModal>
  </app-layout>
</template>

<script>
import { Head } from '@inertiajs/vue3';
import AppLayout from './AppLayout.vue';
import UserList from '../components/UserList.vue';
import UserForm from '../components/UserForm.vue';
import BaseButton from '../components/ui/BaseButton.vue';
import BaseModal from '../components/ui/BaseModal.vue';

export default {
  components: { AppLayout, UserList, UserForm, BaseButton, BaseModal },
  data() {
    return { showModal: false, editingUser: null };
  },
  computed: {
    modalTitle() {
      return this.editingUser ? "Modifier l'utilisateur" : 'Nouvel utilisateur';
    },
    modalSubtitle() {
      return this.editingUser
        ? (this.editingUser.login || '')
        : 'Créez un compte et attribuez-lui un rôle.';
    },
  },
  methods: {
    openCreateModal() {
      this.editingUser = null;
      this.showModal = true;
    },
    openEditModal(user) {
      this.editingUser = user;
      this.showModal = true;
    },
    closeModal() {
      this.showModal = false;
      this.editingUser = null;
    },
    onModalToggle(open) {
      if (!open) this.closeModal();
    },
    onUserSaved() {
      this.closeModal();
      this.$refs.userList?.fetchUsers();
    },
  },
};
</script>
