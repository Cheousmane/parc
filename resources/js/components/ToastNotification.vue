<template>
  <Teleport to="body">
    <transition name="toast">
      <div
        v-if="state.visible"
        :class="['toast', `toast-${state.type || 'info'}`]"
        class="fixed top-4 right-4 z-[100] flex items-center gap-2.5 px-3.5 py-3 rounded-lg border min-w-[280px] max-w-md"
        style="box-shadow: var(--shadow-pop)"
        role="status"
      >
        <span v-html="icon" class="shrink-0"></span>
        <p class="text-[12.5px] font-medium flex-1">{{ state.message }}</p>
        <button @click="hideToast" class="icon-btn icon-btn-sm" aria-label="Fermer la notification">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      </div>
    </transition>
  </Teleport>
</template>

<script>
import { useToast } from '../stores/toast';

export default {
  name: 'ToastNotification',
  setup() {
    const { state, hideToast } = useToast();
    return { state, hideToast };
  },
  computed: {
    icon() {
      const icons = {
        success: '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        error: '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        info: '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
      };
      return icons[this.state.type] || icons.info;
    },
  },
};
</script>

<style scoped>
.toast {
  background: var(--surface);
  border-color: var(--line);
  color: var(--ink);
}
.toast-success {
  background: var(--success-soft);
  border-color: color-mix(in srgb, var(--success) 30%, transparent);
  color: var(--success);
}
.toast-error {
  background: var(--danger-soft);
  border-color: color-mix(in srgb, var(--danger) 30%, transparent);
  color: var(--danger);
}
.toast-info {
  background: var(--info-soft);
  border-color: color-mix(in srgb, var(--info) 30%, transparent);
  color: var(--info);
}
.toast :deep(p) { color: var(--ink); }

.toast-enter-active { transition: opacity .22s cubic-bezier(0.23, 1, 0.32, 1), transform .22s cubic-bezier(0.23, 1, 0.32, 1); }
.toast-leave-active { transition: opacity .12s ease-in, transform .12s ease-in; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translateY(-6px); }
@media (prefers-reduced-motion: reduce) { .toast-enter-active, .toast-leave-active { transition-duration: .01ms !important; } }
</style>
