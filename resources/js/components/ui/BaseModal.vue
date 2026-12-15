<template>
  <Teleport to="body">
    <Transition name="modal">
      <div
        v-if="modelValue"
        class="fixed inset-0 z-[80] flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
        role="presentation"
        @click.self="close"
      >
        <div
          role="dialog"
          aria-modal="true"
          :aria-label="title || undefined"
          class="card w-full overflow-hidden max-h-[calc(100vh-2rem)] flex flex-col"
          :style="{ maxWidth: sizeMap[size] || sizeMap.md }"
        >
          <header class="px-5 py-4 border-b flex items-center justify-between gap-3" style="border-color: var(--line)">
            <div class="min-w-0">
              <h2 class="text-base font-bold truncate" style="color: var(--ink)">{{ title }}</h2>
              <p v-if="subtitle" class="text-xs mt-0.5" style="color: var(--ink-3)">{{ subtitle }}</p>
            </div>
            <button type="button" class="icon-btn -mr-1" aria-label="Fermer" @click="close">
              <svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </header>
          <div class="p-5 overflow-y-auto flex-1">
            <slot />
          </div>
          <footer v-if="$slots.footer" class="px-5 py-3.5 border-t flex flex-wrap justify-end gap-2" style="border-color: var(--line)">
            <slot name="footer" />
          </footer>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { onBeforeUnmount, onMounted, watch } from 'vue';

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  title: { type: String, default: '' },
  subtitle: { type: String, default: '' },
  size: { type: String, default: 'md' },
});

const emit = defineEmits(['update:modelValue', 'close']);

const sizeMap = { sm: '420px', md: '560px', lg: '760px', xl: '980px' };

function close() {
  emit('update:modelValue', false);
  emit('close');
}

function onKeydown(event) {
  if (event.key === 'Escape' && props.modelValue) close();
}

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));

watch(() => props.modelValue, (open) => {
  document.body.style.overflow = open ? 'hidden' : '';
});

onBeforeUnmount(() => { document.body.style.overflow = ''; });
</script>
