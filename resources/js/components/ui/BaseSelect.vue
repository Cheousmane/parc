<template>
  <div class="w-full min-w-0">
    <label v-if="label" :for="selectId" class="field-label">{{ label }}</label>
    <select
      v-bind="$attrs"
      :id="selectId"
      :value="modelValue"
      :disabled="disabled"
      :aria-invalid="error ? 'true' : undefined"
      class="field-input"
      @change="$emit('update:modelValue', $event.target.value)"
    >
      <option v-if="placeholder" :value="emptyValue">{{ placeholder }}</option>
      <option v-for="opt in normalizedOptions" :key="opt.value" :value="opt.value">
        {{ opt.label }}
      </option>
      <slot />
    </select>
    <p v-if="error" class="field-error">{{ error }}</p>
    <p v-else-if="hint" class="field-help">{{ hint }}</p>
  </div>
</template>

<script setup>
import { computed, useId } from 'vue';

defineOptions({ inheritAttrs: false });

const props = defineProps({
  label: { type: String, default: '' },
  modelValue: { type: [String, Number, null], default: '' },
  options: { type: Array, default: () => [] },
  placeholder: { type: String, default: '' },
  emptyValue: { type: [String, Number], default: '' },
  hint: { type: String, default: '' },
  error: { type: String, default: '' },
  disabled: { type: Boolean, default: false },
});

defineEmits(['update:modelValue']);

const selectId = useId();

const normalizedOptions = computed(() => props.options.map((opt) => {
  if (opt && typeof opt === 'object') {
    return { value: opt.value ?? opt.id, label: opt.label ?? opt.name ?? String(opt.value ?? opt.id) };
  }
  return { value: opt, label: String(opt) };
}));
</script>
