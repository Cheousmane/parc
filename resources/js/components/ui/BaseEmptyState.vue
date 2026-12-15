<template>
  <div class="empty-state">
    <div v-if="$slots.icon || icon" class="mx-auto mb-2.5 w-10 h-10 rounded-xl grid place-items-center" style="background: var(--surface-3); color: var(--ink-3)">
      <slot name="icon">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
        </svg>
      </slot>
    </div>
    <p class="text-[13px] font-semibold" style="color: var(--ink-2)">{{ title }}</p>
    <p v-if="description" class="text-xs mt-1 max-w-md mx-auto" style="color: var(--ink-3)">{{ description }}</p>
    <div v-if="$slots.action" class="mt-3.5 flex justify-center"><slot name="action" /></div>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, default: 'Aucune donnée' },
  description: { type: String, default: '' },
  icon: { type: Boolean, default: true },
});
</script>
