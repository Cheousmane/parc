<template>
  <Teleport to="body">
    <Transition name="ui-drawer">
      <div v-if="modelValue" class="ui-drawer-overlay" @click.self="close">
        <aside class="ui-drawer-panel" :class="{ left: side === 'left' }" role="dialog" aria-modal="true" :aria-label="title || undefined">
          <header class="ui-drawer-head">
            <div class="min-w-0">
              <h2 class="text-base font-bold truncate" style="color: var(--ink)">{{ title }}</h2>
              <p v-if="subtitle" class="text-xs mt-0.5" style="color: var(--ink-3)">{{ subtitle }}</p>
            </div>
            <button type="button" class="icon-btn -mr-1" aria-label="Fermer" @click="close">
              <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </header>
          <div class="ui-drawer-body"><slot /></div>
          <footer v-if="$slots.footer" class="ui-drawer-foot"><slot name="footer" /></footer>
        </aside>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { onBeforeUnmount, onMounted } from 'vue';

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, default: '' },
  subtitle: { type: String, default: '' },
  side: { type: String, default: 'right' },
});

const emit = defineEmits(['update:modelValue', 'close']);

function close() {
  emit('update:modelValue', false);
  emit('close');
}

function onKeydown(event) {
  if (event.key === 'Escape' && props.modelValue) close();
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>
