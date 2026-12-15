<template>
  <div class="ui-tabs" role="tablist">
    <button
      v-for="tab in tabs"
      :key="tab.key"
      type="button"
      role="tab"
      class="ui-tab"
      :aria-selected="modelValue === tab.key ? 'true' : 'false'"
      :disabled="tab.disabled"
      @click="$emit('update:modelValue', tab.key)"
    >
      {{ tab.label }}
      <span v-if="tab.badge !== undefined && tab.badge !== null" class="badge badge-neutral text-[10.5px] px-1.5">{{ tab.badge }}</span>
    </button>
  </div>
</template>

<script setup>
defineProps({
  modelValue: { type: [String, Number], default: '' },
  tabs: { type: Array, default: () => [] },
});

defineEmits(['update:modelValue']);
</script>
