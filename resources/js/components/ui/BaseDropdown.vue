<template>
  <div ref="root" class="ui-dropdown">
    <slot name="trigger" :toggle="toggle" :open="open" />
    <Transition name="dropdown">
      <div v-if="open" class="ui-dropdown-menu" role="menu" :style="{ minWidth: minWidth }">
        <slot :close="close" />
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

defineProps({
  minWidth: { type: String, default: '190px' },
});

const open = ref(false);
const root = ref(null);

function toggle() { open.value = !open.value; }
function close() { open.value = false; }

function onDocumentClick(event) {
  if (root.value && !root.value.contains(event.target)) close();
}

function onKeydown(event) {
  if (event.key === 'Escape') close();
}

onMounted(() => {
  document.addEventListener('click', onDocumentClick);
  window.addEventListener('keydown', onKeydown);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', onDocumentClick);
  window.removeEventListener('keydown', onKeydown);
});

defineExpose({ open, close, toggle });
</script>
