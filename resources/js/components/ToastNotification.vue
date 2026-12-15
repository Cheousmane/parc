<template>
  <Teleport to="body">
    <transition name="toast">
      <div v-if="state.visible" :class="toastClasses"
           class="fixed top-4 right-4 z-[100] flex items-center gap-2.5 px-3.5 py-3 rounded-lg border min-w-[280px] max-w-md"
           style="box-shadow: var(--shadow-pop)" role="status">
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
    toastClasses() {
      return {
        success: 'bg-emerald-50 dark:bg-emerald-900/40 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200',
        error: 'bg-red-50 dark:bg-red-900/40 border-red-200 dark:border-red-800 text-red-800 dark:text-red-200',
        info: 'bg-blue-50 dark:bg-blue-900/40 border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200',
      }[this.state.type] || 'bg-white dark:bg-slate-900 border-slate-200 dark:border-white/10 text-slate-800 dark:text-slate-200';
    },
    icon() {
      const icons = {
        success: '<svg class="w-4 h-4 text-emerald-500 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        error: '<svg class="w-4 h-4 text-red-500 dark:text-red-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        info: '<svg class="w-4 h-4 text-blue-500 dark:text-blue-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
      };
      return icons[this.state.type] || icons.info;
    },
  },
};
</script>

<style scoped>
.toast-enter-active { transition: opacity .22s cubic-bezier(0.23, 1, 0.32, 1), transform .22s cubic-bezier(0.23, 1, 0.32, 1); }
.toast-leave-active { transition: opacity .12s ease-in, transform .12s ease-in; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translateY(-6px); }
@media (prefers-reduced-motion: reduce) { .toast-enter-active, .toast-leave-active { transition-duration: .01ms !important; } }
</style>
