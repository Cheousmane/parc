<template>
  <div class="w-full min-w-0">
    <label v-if="label" :for="selectId" class="field-label">{{ label }}</label>
    <AppSelect
      v-bind="$attrs"
      :id="selectId"
      :modelValue="modelValue"
      :options="options"
      :placeholder="placeholder"
      :disabled="disabled"
      :error="!!error"
      @update:modelValue="$emit('update:modelValue', $event)"
      @change="$emit('change', $event)"
    />
    <p v-if="error" class="field-error">{{ error }}</p>
    <p v-else-if="hint" class="field-help">{{ hint }}</p>
  </div>
</template>

<script setup>
import { useId } from 'vue';
import AppSelect from '../AppSelect.vue';

defineOptions({ inheritAttrs: false });

defineProps({
  label: { type: String, default: '' },
  modelValue: { type: [String, Number, null], default: '' },
  options: { type: Array, default: () => [] },
  placeholder: { type: String, default: 'Sélectionner' },
  emptyValue: { type: [String, Number], default: '' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue', 'change']);

const selectId = useId();
</script>
