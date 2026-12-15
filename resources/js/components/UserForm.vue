<template>
  <form @submit.prevent="submitForm" class="space-y-5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
      <div>
        <label class="uppercase tracking-wider font-semibold text-xs text-gray-600 dark:text-gray-400 mb-1.5">Login *</label>
        <input type="text" v-model="form.login" placeholder="Identifiant de connexion" required
               class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
        <p v-if="errors.login" class="text-red-500 text-xs mt-1.5">{{ errors.login[0] }}</p>
      </div>
      <div>
        <label class="uppercase tracking-wider font-semibold text-xs text-gray-600 dark:text-gray-400 mb-1.5">Nom complet *</label>
        <input type="text" v-model="form.name" placeholder="Nom de l'utilisateur" required
               class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
        <p v-if="errors.name" class="text-red-500 text-xs mt-1.5">{{ errors.name[0] }}</p>
      </div>
      <div>
        <label class="uppercase tracking-wider font-semibold text-xs text-gray-600 dark:text-gray-400 mb-1.5">Email</label>
        <input type="email" v-model="form.email" placeholder="email@exemple.com" required
               class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
        <p v-if="errors.email" class="text-red-500 text-xs mt-1.5">{{ errors.email[0] }}</p>
      </div>
      <div>
        <label class="uppercase tracking-wider font-semibold text-xs text-gray-600 dark:text-gray-400 mb-1.5">{{ isEditing ? 'Nouveau mot de passe (optionnel)' : 'Mot de passe *' }}</label>
        <input type="password" v-model="form.password" placeholder="Minimum 6 caractères" :required="!isEditing"
               class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-gray-800 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200" />
        <p v-if="errors.password" class="text-red-500 text-xs mt-1.5">{{ errors.password[0] }}</p>
      </div>
      <div>
        <label class="uppercase tracking-wider font-semibold text-xs text-gray-600 dark:text-gray-400 mb-1.5">Rôle *</label>
        <select v-model="form.role" required
                class="w-full rounded-xl border border-gray-200 dark:border-slate-700 bg-white dark:bg-slate-900/50 px-4 py-2.5 text-gray-800 dark:text-gray-200 shadow-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all duration-200">
          <option value="">Sélectionner...</option>
          <option value="user">Utilisateur</option>
          <option value="admin">Administrateur</option>
        </select>
        <p v-if="errors.role" class="text-red-500 text-xs mt-1.5">{{ errors.role[0] }}</p>
      </div>
    </div>

    <div class="flex items-center gap-3 pt-5 border-t border-gray-100 dark:border-white/10">
      <button type="submit" :disabled="loading"
              class="btn-premium btn-primary-premium">
        <span v-if="loading" class="flex items-center gap-2">
          <svg class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
          Enregistrement...
        </span>
        <span v-else>{{ isEditing ? 'Mettre à jour' : "Créer l'utilisateur" }}</span>
      </button>
      <button type="button" @click="resetForm"
              class="btn-premium btn-secondary-premium">
        Réinitialiser
      </button>
    </div>
  </form>
</template>

<script>
import axios from 'axios';
import { showToast } from '../stores/toast';

export default {
  name: 'UserForm',
  props: { user: { type: Object, default: null } },
  emits: ['saved'],
  data() {
    return {
      form: { login: '', name: '', email: '', password: '', role: 'user' },
      errors: {},
      loading: false,
    };
  },
  computed: { isEditing() { return !!this.user; } },
  created() {
    if (this.user) {
      this.form = { login: this.user.login, name: this.user.name, email: this.user.email, password: '', role: this.user.role };
    }
  },
  methods: {
    async submitForm() {
      this.loading = true;
      this.errors = {};
      try {
        if (this.isEditing) {
          const payload = { ...this.form };
          if (!payload.password) delete payload.password;
          await axios.put(`/api/users/${this.user.id}`, payload);
          showToast({ type: 'success', message: 'Utilisateur mis à jour.' });
          this.$emit('saved');
        } else {
          await axios.post('/api/users', this.form);
          showToast({ type: 'success', message: 'Utilisateur créé avec succès.' });
          this.resetForm();
          this.$emit('saved');
        }
      } catch (error) {
        if (error.response?.status === 422) {
          this.errors = error.response.data.errors || {};
          showToast({ type: 'error', message: 'Veuillez corriger les erreurs du formulaire.' });
        } else {
          showToast({ type: 'error', message: 'Erreur lors de l\'enregistrement.' });
        }
      } finally { this.loading = false; }
    },
    resetForm() {
      this.form = { login: '', name: '', email: '', password: '', role: 'user' };
      this.errors = {};
    },
  },
};
</script>
