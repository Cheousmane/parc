<template>
  <div class="w-full min-w-0">
    <label v-if="label" :for="fieldId" class="field-label">{{ label }}</label>
    <input
      v-bind="$attrs"
      :id="fieldId"
      type="date"
      :value="modelValue"
      :min="min"
      :max="max"
      :disabled="disabled"
      class="field-input"
      @input="$emit('update:modelValue', $event.target.value)"
    />
    <p v-if="error" class="field-error">{{ error }}</p>
  </div>
</template>

<script setup>
import { useId } from 'vue';

defineOptions({ inheritAttrs: false });

defineProps({
  label: { type: String, default: '' },
  modelValue: { type: String, default: '' },
  min: { type: String, default: '' },
  max: { type: String, default: '' },
  error: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);

const fieldId = useId();
</script>
