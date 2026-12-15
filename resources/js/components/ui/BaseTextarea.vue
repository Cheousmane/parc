<template>
  <div class="w-full min-w-0">
    <label v-if="label" :for="fieldId" class="field-label">{{ label }}</label>
    <textarea
      v-bind="$attrs"
      :id="fieldId"
      :value="modelValue"
      :rows="rows"
      :placeholder="placeholder"
      :disabled="disabled"
      :aria-invalid="error ? 'true' : undefined"
      class="field-input"
      @input="$emit('update:modelValue', $event.target.value)"
    ></textarea>
    <p v-if="error" class="field-error">{{ error }}</p>
    <p v-else-if="hint" class="field-help">{{ hint }}</p>
  </div>
</template>

<script setup>
import { useId } from 'vue';

defineOptions({ inheritAttrs: false });

defineProps({
  label: { type: String, default: '' },
  modelValue: { type: String, default: '' },
  rows: { type: [String, Number], default: 3 },
  placeholder: { type: String, default: '' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);

const fieldId = useId();
</script>
