<template>
  <nav class="ui-breadcrumb" aria-label="Fil d'Ariane">
    <template v-for="(item, index) in items" :key="`${item.label}-${index}`">
      <Link v-if="item.href && index < items.length - 1" :href="item.href">{{ item.label }}</Link>
      <span v-else :class="{ 'ui-breadcrumb-current': index === items.length - 1 }" :aria-current="index === items.length - 1 ? 'page' : undefined">{{ item.label }}</span>
      <span v-if="index < items.length - 1" class="ui-breadcrumb-sep" aria-hidden="true">/</span>
    </template>
  </nav>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
  items: { type: Array, default: () => [] },
});
</script>
