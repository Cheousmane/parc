<template>
  <Head><title>Utilisateurs — Gestion Parc Informatique Callme Mali</title></Head>
  <app-layout>
    <div class="page-actions">
      <button @click="openCreateModal" class="btn btn-primary">
        + Nouvel utilisateur
      </button>
    </div>

    <div class="card-premium overflow-hidden">
      <UserList ref="userList" @edit="openEditModal" />
    </div>

    <transition name="modal">
      <div v-if="showModal" @click.self="closeModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-100/80 dark:border-white/10 max-w-2xl w-full mx-4 overflow-hidden">
          <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 dark:border-white/10">
            <h2 class="text-lg font-bold text-gray-800 dark:text-gray-100">
              {{ editingUser ? "Modifier l'utilisateur" : 'Nouvel utilisateur' }}
            </h2>
            <button @click.stop="closeModal" class="p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition-all duration-200">
              <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>
          <div class="p-6 sm:p-8">
            <UserForm :user="editingUser" @saved="onUserSaved" />
          </div>
        </div>
      </div>
    </transition>
  </app-layout>
</template>

<script>
import { Head } from '@inertiajs/vue3';
import AppLayout from './AppLayout.vue';
import UserList from '../components/UserList.vue';
import UserForm from '../components/UserForm.vue';

export default {
  components: { AppLayout, UserList, UserForm },
  data() {
    return { showModal: false, editingUser: null };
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
    onUserSaved() {
      this.closeModal();
      this.$refs.userList?.fetchUsers();
    },
  },
};
</script>
