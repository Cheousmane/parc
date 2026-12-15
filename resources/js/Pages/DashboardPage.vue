<template>
  <Head><title>Tableau de bord — Gestion Parc Informatique CALME MALI</title></Head>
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
