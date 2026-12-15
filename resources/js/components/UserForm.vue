<template>
  <form @submit.prevent="submitForm" class="flex flex-col gap-4">
    <BaseAlert v-if="formError" variant="danger" title="Enregistrement impossible.">
      {{ formError }}
    </BaseAlert>

    <BaseAlert v-else-if="hasFieldErrors" variant="warning" title="Vérifiez les informations saisies.">
      Certains champs nécessitent une correction avant de continuer.
    </BaseAlert>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <BaseInput
        v-model="form.login"
        label="Login *"
        placeholder="Identifiant de connexion"
        :error="errors.login?.[0]"
        autocomplete="off"
        required
      >
        <template #prefix>
          <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
          </svg>
        </template>
      </BaseInput>

      <BaseInput
        v-model="form.name"
        label="Nom complet *"
        placeholder="Nom de l'utilisateur"
        :error="errors.name?.[0]"
        autocomplete="off"
        required
      >
        <template #prefix>
          <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 20h10M12 3a4 4 0 100 8 4 4 0 000-8zM5 20a7 7 0 0114 0" />
          </svg>
        </template>
      </BaseInput>

      <BaseInput
        v-model="form.email"
        type="email"
        label="Adresse e-mail"
        placeholder="email@exemple.com"
        :error="errors.email?.[0]"
        autocomplete="off"
        required
      >
        <template #prefix>
          <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
          </svg>
        </template>
      </BaseInput>

      <BaseInput
        v-model="form.password"
        :type="showPassword ? 'text' : 'password'"
        :label="isEditing ? 'Nouveau mot de passe (optionnel)' : 'Mot de passe *'"
        :placeholder="isEditing ? 'Laisser vide pour conserver' : 'Minimum 6 caractères'"
        :error="errors.password?.[0]"
        :hint="isEditing ? 'Laissez vide pour ne pas modifier le mot de passe.' : ''"
        autocomplete="new-password"
        :required="!isEditing"
      >
        <template #prefix>
          <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 pointer-events-none" style="color: var(--ink-3)" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
          </svg>
        </template>
      </BaseInput>

      <BaseSelect
        v-model="form.role"
        label="Rôle *"
        :options="roleOptions"
        placeholder="Sélectionner un rôle"
        :error="errors.role?.[0]"
      />

      <div class="flex items-end">
        <button
          type="button"
          class="btn btn-secondary w-full"
          :aria-pressed="showPassword ? 'true' : 'false'"
          @click="showPassword = !showPassword"
        >
          <svg v-if="showPassword" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
          </svg>
          <svg v-else fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
          </svg>
          {{ showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe' }}
        </button>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2 pt-4 border-t" style="border-color: var(--line)">
      <BaseButton type="submit" variant="primary" :loading="loading">
        {{ loading ? 'Enregistrement…' : (isEditing ? 'Mettre à jour' : "Créer l'utilisateur") }}
      </BaseButton>
      <BaseButton variant="secondary" :disabled="loading" @click="resetForm">
        Réinitialiser
      </BaseButton>
    </div>
  </form>
</template>

<script>
import axios from 'axios';
import { showToast } from '../stores/toast';
import BaseInput from './ui/BaseInput.vue';
import BaseSelect from './ui/BaseSelect.vue';
import BaseButton from './ui/BaseButton.vue';
import BaseAlert from './ui/BaseAlert.vue';

export default {
  name: 'UserForm',
  components: { BaseInput, BaseSelect, BaseButton, BaseAlert },
  props: { user: { type: Object, default: null } },
  emits: ['saved'],
  data() {
    return {
      form: { login: '', name: '', email: '', password: '', role: 'user' },
      errors: {},
      formError: '',
      showPassword: false,
      loading: false,
      roleOptions: [
        { value: 'user', label: 'Utilisateur' },
        { value: 'admin', label: 'Administrateur' },
      ],
    };
  },
  computed: {
    isEditing() { return !!this.user; },
    hasFieldErrors() { return Object.keys(this.errors || {}).length > 0; },
  },
  created() {
    if (this.user) {
      this.form = { login: this.user.login, name: this.user.name, email: this.user.email, password: '', role: this.user.role };
    }
  },
  methods: {
    async submitForm() {
      this.loading = true;
      this.errors = {};
      this.formError = '';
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
          this.formError = error.response?.data?.message || 'Une erreur est survenue lors de l\'enregistrement.';
          showToast({ type: 'error', message: 'Erreur lors de l\'enregistrement.' });
        }
      } finally { this.loading = false; }
    },
    resetForm() {
      this.form = { login: '', name: '', email: '', password: '', role: 'user' };
      this.errors = {};
      this.formError = '';
      this.showPassword = false;
    },
  },
};
</script>
