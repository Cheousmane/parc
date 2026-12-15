<template>
  <Head><title>Rapports — Gestion Parc Informatique Callme Mali</title></Head>
  <app-layout>
    <div class="card-premium dark:bg-slate-900 dark:border-white/10 overflow-hidden">
      <div class="p-6 sm:p-8">
        <ReportExport />
      </div>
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
