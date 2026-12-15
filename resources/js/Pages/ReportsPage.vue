<template>
  <Head><title>Rapports — Gestion Parc Informatique CALLME MALI</title></Head>
  <app-layout>
    <div class="dash-page">
      <!-- En-tête -->
      <header class="dash-head">
        <div class="min-w-0">
          <p class="dash-overline">Analyse · Rapports</p>
          <h1 class="dash-title">Rapports</h1>
          <p class="dash-subtitle">
            Générez et exportez les rapports de changements de matériel sur la période de votre choix.
          </p>
        </div>
      </header>

      <section class="card report-shell" aria-label="Export de rapports">
        <ReportExport />
      </section>
    </div>
  </app-layout>
</template>

<script>
import { Head } from '@inertiajs/vue3';
import AppLayout from './AppLayout.vue';
import ReportExport from '../components/ReportExport.vue';

export default {
  components: { AppLayout, ReportExport },
};
</script>

<style scoped>
.report-shell { padding: 1.1rem; min-width: 0; }
@media (max-width: 640px) {
  .report-shell { padding: .85rem; }
}
</style>
