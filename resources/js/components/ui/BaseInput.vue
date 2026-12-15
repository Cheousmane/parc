<template>
  <div class="w-full min-w-0">
    <label v-if="label" :for="inputId" class="field-label">{{ label }}</label>
    <div class="relative">
      <slot name="prefix" />
      <input
        v-bind="$attrs"
        :id="inputId"
        :type="type"
        :value="modelValue"
        :placeholder="placeholder"
        :disabled="disabled"
        :aria-invalid="error ? 'true' : undefined"
        :aria-describedby="error ? `${inputId}-error` : hint ? `${inputId}-hint` : undefined"
        class="field-input"
        :class="{ 'pl-9': $slots.prefix }"
        @input="$emit('update:modelValue', $event.target.value)"
      />
    </div>
    <p v-if="error" :id="`${inputId}-error`" class="field-error">{{ error }}</p>
    <p v-else-if="hint" :id="`${inputId}-hint`" class="field-help">{{ hint }}</p>
  </div>
</template>

<script setup>
import { useId } from 'vue';

defineOptions({ inheritAttrs: false });

defineProps({
  label: { type: String, default: '' },
  modelValue: { type: [String, Number], default: '' },
  type: { type: String, default: 'text' },
  placeholder: { type: String, default: '' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);

const inputId = useId();
</script>
