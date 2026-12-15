<template>
  <Head><title>Nouveau changement — Gestion Parc Informatique CALLME MALI</title></Head>
  <app-layout>
    <template #header>
      <button
        @click="$inertia.visit('/changements')"
        class="icon-btn"
        title="Retour aux changements"
        aria-label="Retour aux changements"
      >
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 12H5m7-7l-7 7 7 7" />
        </svg>
      </button>
    </template>

    <div class="dash-page">
      <!-- En-tête -->
      <header class="dash-head">
        <div class="min-w-0">
          <p class="dash-overline">Opérations · Changements</p>
          <h1 class="dash-title">Nouveau changement</h1>
          <p class="dash-subtitle">
            Enregistrez une nouvelle opération de remplacement ou de changement de matériel.
          </p>
        </div>
        <div class="dash-head-actions">
          <Link href="/changements" class="btn btn-secondary btn-sm">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 12H5m7-7l-7 7 7 7" />
            </svg>
            Retour aux changements
          </Link>
        </div>
      </header>

      <EquipmentChangeForm />
    </div>
  </app-layout>
</template>

<script>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from './AppLayout.vue';
import EquipmentChangeForm from '../components/EquipmentChangeForm.vue';

export default {
  components: { AppLayout, EquipmentChangeForm, Link },
};
</script>
