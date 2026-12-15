<template>
  <Head><title>Changements — Gestion Parc Informatique Callme Mali</title></Head>
  <app-layout>
    <EquipmentChangeList @edit="editChange" />

    <transition name="modal">
      <div v-if="editingChange" @click.self="editingChange = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-gray-100/80 dark:border-white/10 max-w-4xl w-full mx-4 max-h-[calc(100vh-2rem)] overflow-y-auto">
          <div class="p-6 sm:p-8">
            <EquipmentChangeForm :change="editingChange" @close="editingChange = null" />
          </div>
        </div>
      </div>
    </transition>
  </app-layout>
</template>

<script>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from './AppLayout.vue';
import EquipmentChangeList from '../components/EquipmentChangeList.vue';
import EquipmentChangeForm from '../components/EquipmentChangeForm.vue';

export default {
  components: { AppLayout, EquipmentChangeList, EquipmentChangeForm },
  data() {
    return { editingChange: null };
  },
  methods: {
    editChange(item) {
      this.editingChange = item;
    },
  },
};
</script>
