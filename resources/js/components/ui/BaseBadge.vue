<template>
  <span v-bind="$attrs" :class="['badge', variantClass]">
    <span v-if="dot" class="badge-dot" :style="{ background: dotColor }" aria-hidden="true"></span>
    <slot />
  </span>
</template>

<script setup>
import { computed } from 'vue';

defineOptions({ inheritAttrs: false });

const props = defineProps({
  variant: { type: String, default: 'neutral' },
  dot: { type: Boolean, default: false },
});

const variantClass = computed(() => ({
  neutral: 'badge-neutral',
  brand: 'badge-brand',
  success: 'badge-success',
  warning: 'badge-warning',
  danger: 'badge-danger',
  info: 'badge-info',
}[props.variant] || 'badge-neutral'));

const dotColor = computed(() => ({
  neutral: 'var(--ink-3)',
  brand: 'var(--brand)',
  success: 'var(--success)',
  warning: 'var(--warning)',
  danger: 'var(--danger)',
  info: 'var(--info)',
}[props.variant] || 'var(--ink-3)'));
</script>
