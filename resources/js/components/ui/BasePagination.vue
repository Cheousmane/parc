<template>
  <nav class="flex flex-wrap items-center justify-between gap-3" aria-label="Pagination">
    <p class="text-xs" style="color: var(--ink-3)">
      <template v-if="total > 0">
        Affichage de {{ from }} à {{ to }} sur <strong class="tnum" style="color: var(--ink-2)">{{ total }}</strong>
      </template>
      <template v-else>Aucun résultat</template>
    </p>
    <div v-if="lastPage > 1" class="flex items-center gap-1.5">
      <BaseButton size="sm" :disabled="currentPage <= 1" @click="go(currentPage - 1)">Précédent</BaseButton>
      <span class="text-xs tnum px-2" style="color: var(--ink-2)">Page {{ currentPage }} / {{ lastPage }}</span>
      <BaseButton size="sm" :disabled="currentPage >= lastPage" @click="go(currentPage + 1)">Suivant</BaseButton>
    </div>
  </nav>
</template>

<script setup>
import { computed } from 'vue';
import BaseButton from './BaseButton.vue';

const props = defineProps({
  currentPage: { type: Number, default: 1 },
  lastPage: { type: Number, default: 1 },
  total: { type: Number, default: 0 },
  perPage: { type: Number, default: 20 },
});

const emit = defineEmits(['change']);

const from = computed(() => (props.total === 0 ? 0 : (props.currentPage - 1) * props.perPage + 1));
const to = computed(() => Math.min(props.total, props.currentPage * props.perPage));

function go(page) {
  if (page < 1 || page > props.lastPage || page === props.currentPage) return;
  emit('change', page);
}
</script>
