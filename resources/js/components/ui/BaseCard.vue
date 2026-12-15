<template>
  <component :is="as" v-bind="$attrs" :class="['card', { 'overflow-hidden': overflow }, padded ? 'p-5' : '']">
    <header v-if="$slots.header || title" class="card-head" :class="{ 'has-divider': divider }">
      <slot name="header">
        <div>
          <h3 class="card-title">{{ title }}</h3>
          <p v-if="subtitle" class="card-subtitle">{{ subtitle }}</p>
        </div>
      </slot>
      <div v-if="$slots.actions" class="card-actions"><slot name="actions" /></div>
    </header>
    <div :class="bodyClass">
      <slot />
    </div>
    <footer v-if="$slots.footer" class="card-foot"><slot name="footer" /></footer>
  </component>
</template>

<script setup>
defineOptions({ inheritAttrs: false });

defineProps({
  as: { type: String, default: 'section' },
  title: { type: String, default: '' },
  subtitle: { type: String, default: '' },
  padded: { type: Boolean, default: false },
  overflow: { type: Boolean, default: false },
  divider: { type: Boolean, default: true },
  bodyClass: { type: String, default: '' },
});
</script>
