<template>
  <div :class="['alert-strip', variantClass]" :role="variant === 'danger' ? 'alert' : 'status'">
    <svg v-if="showIcon" class="w-4 h-4 shrink-0 mt-[1px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
      <path v-if="variant === 'danger' || variant === 'warning'" stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z" />
      <path v-else stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M12 21a9 9 0 100-18 9 9 0 000 18z" />
    </svg>
    <div class="min-w-0 flex-1">
      <p v-if="title" class="font-semibold">{{ title }}</p>
      <div :class="{ 'mt-0.5': title }"><slot>{{ message }}</slot></div>
    </div>
    <slot name="action" />
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  variant: { type: String, default: 'info' },
  title: { type: String, default: '' },
  message: { type: String, default: '' },
  showIcon: { type: Boolean, default: true },
});

const variantClass = computed(() => ({
  info: 'alert-info',
  success: 'alert-success',
  warning: 'alert-warn',
  danger: 'alert-danger',
}[props.variant] || 'alert-info'));
</script>
