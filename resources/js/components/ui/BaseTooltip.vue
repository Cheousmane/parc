<template>
  <span class="ui-tooltip-wrap">
    <slot />
    <span v-if="text" class="ui-tooltip" role="tooltip">{{ text }}</span>
  </span>
</template>

<script setup>
defineProps({
  text: { type: String, default: '' },
});
</script>
