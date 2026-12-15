<template>
  <Head><title>Changements — Gestion Parc Informatique CALLME MALI</title></Head>
  <app-layout>
    <EquipmentChangeList @edit="editChange" />

    <!-- Édition -->
    <BaseModal
      :model-value="!!editingChange"
      :title="editingChange?.equipment_name || 'Modifier le changement'"
      :subtitle="editingChange ? `Changement #${editingChange.id}` : ''"
      size="xl"
      @update:model-value="editingChange = null"
    >
      <EquipmentChangeForm
        v-if="editingChange"
        :change="editingChange"
        @close="editingChange = null"
      />
    </BaseModal>
  </app-layout>
</template>

<script>
import { Head } from '@inertiajs/vue3';
import AppLayout from './AppLayout.vue';
import EquipmentChangeList from '../components/EquipmentChangeList.vue';
import EquipmentChangeForm from '../components/EquipmentChangeForm.vue';
import BaseModal from '../components/ui/BaseModal.vue';

export default {
  components: { AppLayout, EquipmentChangeList, EquipmentChangeForm, BaseModal },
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
