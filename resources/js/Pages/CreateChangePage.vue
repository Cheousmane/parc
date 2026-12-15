<template>
  <Head><title>Nouveau changement — Gestion Parc Informatique Callme Mali</title></Head>
  <app-layout>
    <template #header>
      <button @click="$inertia.visit('/changements')" class="grid place-items-center w-9 h-9 rounded-xl text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-white/5 hover:text-slate-800 dark:hover:text-slate-100 transition" title="Retour aux changements" aria-label="Retour aux changements">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5m7-7l-7 7 7 7"/></svg>
      </button>
    </template>

    <div class="w-full min-w-0">

      <div class="form-shell card-premium">
        <div class="form-shell-body">
          <EquipmentChangeForm />
        </div>
      </div>
    </div>
  </app-layout>
</template>

<script>
import { Head } from '@inertiajs/vue3';
import AppLayout from './AppLayout.vue';
import EquipmentChangeForm from '../components/EquipmentChangeForm.vue';

export default {
  components: { AppLayout, EquipmentChangeForm },
};
</script>

<style scoped>
.form-shell { overflow: hidden; }
.form-shell-body { padding: 28px 28px 30px; }
@media (max-width: 720px) {
  .form-shell-body { padding: 20px; }
}
</style>
