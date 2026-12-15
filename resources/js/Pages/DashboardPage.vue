<template>
  <Head><title>Tableau de Bord — Gestion Parc Informatique Callme Mali</title></Head>
  <app-layout>
    <Dashboard />
  </app-layout>
</template>

<script>
import { Head } from '@inertiajs/vue3';
import AppLayout from './AppLayout.vue';
import Dashboard from '../components/Dashboard.vue';

export default {
  components: { AppLayout, Dashboard },
};
</script>
