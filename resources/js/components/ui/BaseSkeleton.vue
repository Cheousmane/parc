<template>
  <div class="skeleton" :style="{ width, height, borderRadius: rounded }" aria-hidden="true"></div>
</template>

<script setup>
defineProps({
  width: { type: String, default: '100%' },
  height: { type: String, default: '1rem' },
  rounded: { type: String, default: '6px' },
});
</script>
