<template>
  <div class="app-select" :class="[{ open, disabled, sm: size === 'sm', error }]" ref="root">
    <button
      :id="id"
      type="button"
      class="app-select-trigger"
      :aria-haspopup="'listbox'"
      :aria-expanded="open ? 'true' : 'false'"
      :aria-controls="listId"
      :disabled="disabled"
      @click="toggle"
      @keydown="onTriggerKeydown"
    >
      <span class="app-select-value" :class="{ placeholder: !selectedOption }">
        {{ selectedOption ? selectedOption.label : placeholder }}
      </span>
      <svg class="app-select-caret" :class="{ open }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 9l-7 7-7-7"/>
      </svg>
    </button>

    <transition name="app-select-menu">
      <div v-if="open" class="app-select-menu-wrap" :style="menuStyle">
        <ul :id="listId" class="app-select-menu" role="listbox" :aria-labelledby="id" tabindex="-1" ref="list">
          <li
            v-for="(opt, idx) in normalizedOptions"
            :key="String(opt.value)"
            role="option"
            :aria-selected="isSelected(opt)"
            class="app-select-option"
            :class="{ selected: isSelected(opt), active: idx === activeIndex }"
            @mouseenter="activeIndex = idx"
            @mousedown.prevent
            @click="selectOption(opt)"
          >
            <span class="app-select-option-label">{{ opt.label }}</span>
            <svg v-if="isSelected(opt)" class="app-select-check" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
          </li>
        </ul>
      </div>
    </transition>
  </div>
</template>

<script>
let uid = 0;
export default {
  name: 'AppSelect',
  props: {
    modelValue: { type: [String, Number, null], default: '' },
    options: { type: Array, default: () => [] }, // [{value,label}] or strings
    placeholder: { type: String, default: 'Sélectionner' },
    id: { type: String, default: '' },
    disabled: { type: Boolean, default: false },
    size: { type: String, default: 'md' },
    error: { type: Boolean, default: false },
  },
  emits: ['update:modelValue', 'change'],
  data() {
    uid += 1;
    return { open: false, activeIndex: -1, localId: `app-select-${uid}`, menuStyle: {} };
  },
  computed: {
    listId() { return `${this.id || this.localId}-list`; },
    normalizedOptions() {
      return this.options.map(o => (typeof o === 'object' && o !== null ? { value: o.value, label: o.label ?? String(o.value) } : { value: o, label: String(o) }));
    },
    selectedOption() {
      return this.normalizedOptions.find(o => String(o.value) === String(this.modelValue)) || null;
    },
  },
  mounted() {
    document.addEventListener('mousedown', this.onOutside);
    document.addEventListener('touchstart', this.onOutside);
  },
  beforeUnmount() {
    document.removeEventListener('mousedown', this.onOutside);
    document.removeEventListener('touchstart', this.onOutside);
  },
  methods: {
    isSelected(opt) { return String(opt.value) === String(this.modelValue); },
    toggle() {
      if (this.disabled) return;
      this.open = !this.open;
      if (this.open) this.onOpen();
    },
    onOpen() {
      const idx = this.normalizedOptions.findIndex(o => this.isSelected(o));
      this.activeIndex = idx >= 0 ? idx : 0;
      this.$nextTick(() => {
        this.positionMenu();
        this.scrollActiveIntoView();
      });
    },
    positionMenu() {
      // default: open downward; if not enough space, open upward
      const el = this.$refs.root;
      if (!el) return;
      const rect = el.getBoundingClientRect();
      const spaceBelow = window.innerHeight - rect.bottom;
      const spaceAbove = rect.top;
      const desired = Math.min(280, this.normalizedOptions.length * 44 + 16);
      if (spaceBelow < desired && spaceAbove > spaceBelow) {
        this.menuStyle = { bottom: 'calc(100% + 6px)', top: 'auto', transformOrigin: 'bottom center' };
      } else {
        this.menuStyle = { top: 'calc(100% + 6px)', bottom: 'auto', transformOrigin: 'top center' };
      }
    },
    scrollActiveIntoView() {
      const list = this.$refs.list;
      if (!list) return;
      const active = list.children[this.activeIndex];
      if (active && active.scrollIntoView) active.scrollIntoView({ block: 'nearest' });
    },
    selectOption(opt) {
      this.$emit('update:modelValue', opt.value);
      this.$emit('change', opt.value);
      this.open = false;
      this.$nextTick(() => this.$refs.root?.querySelector('.app-select-trigger')?.focus());
    },
    onOutside(e) {
      if (this.open && this.$refs.root && !this.$refs.root.contains(e.target)) this.open = false;
    },
    onTriggerKeydown(e) {
      if (this.disabled) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        if (!this.open) { this.open = true; this.onOpen(); return; }
        const dir = e.key === 'ArrowDown' ? 1 : -1;
        const max = this.normalizedOptions.length - 1;
        if (max < 0) return;
        let next = this.activeIndex + dir;
        if (next < 0) next = 0;
        if (next > max) next = max;
        this.activeIndex = next;
        this.scrollActiveIntoView();
      } else if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        if (!this.open) { this.open = true; this.onOpen(); return; }
        const opt = this.normalizedOptions[this.activeIndex];
        if (opt) this.selectOption(opt);
      } else if (e.key === 'Escape') {
        if (this.open) { e.preventDefault(); this.open = false; }
      } else if (e.key === 'Tab') {
        this.open = false;
      }
    },
  },
};
</script>

<style scoped>
.app-select { position: relative; width: 100%; }
.app-select-trigger {
  width: 100%;
  min-height: 42px;
  padding: 0 40px 0 14px;
  border-radius: 10px;
  border: 1px solid var(--line-strong);
  background: var(--surface-2);
  color: var(--ink);
  font-size: 13px;
  font-weight: 500;
  text-align: left;
  display: flex;
  align-items: center;
  cursor: pointer;
  transition: border-color 180ms ease, box-shadow 180ms ease, background-color 180ms ease;
  outline: none;
}
.app-select-trigger:hover { border-color: var(--brand-line); background: var(--surface); }
.app-select-trigger:focus-visible, .app-select.open .app-select-trigger {
  border-color: var(--brand-2);
  background: var(--surface);
  box-shadow: 0 0 0 3px var(--focus);
}
.app-select.error .app-select-trigger { border-color: var(--danger); background: var(--surface); }
.app-select.disabled .app-select-trigger { opacity: .65; cursor: not-allowed; }
.app-select-value { display: block; width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.app-select-value.placeholder { color: var(--ink-3); font-weight: 400; }
.app-select-caret {
  position: absolute;
  right: 13px;
  top: 50%;
  width: 16px;
  height: 16px;
  color: var(--ink-3);
  transform: translateY(-50%);
  transition: transform 220ms cubic-bezier(.2,.8,.2,1), color 180ms ease;
  pointer-events: none;
}
.app-select-caret.open { transform: translateY(-50%) rotate(180deg); color: var(--brand-2); }

.app-select-menu-wrap {
  position: absolute;
  left: 0;
  right: 0;
  z-index: 50;
}
.app-select-menu {
  margin: 0;
  padding: 6px;
  list-style: none;
  background: var(--surface);
  border: 1px solid var(--line);
  border-radius: 12px;
  box-shadow: var(--shadow-pop);
  max-height: 280px;
  overflow-y: auto;
}
.app-select-option {
  min-height: 42px;
  padding: 10px 12px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  font-size: 13px;
  color: var(--ink-2);
  cursor: pointer;
  transition: background-color 140ms ease, color 140ms ease;
}
.app-select-option:hover, .app-select-option.active { background: var(--surface-3); color: var(--ink); }
.app-select-option.selected {
  background: var(--brand-soft);
  color: var(--brand);
  font-weight: 500;
}
.app-select-option.selected:hover, .app-select-option.selected.active { background: var(--brand-soft); }
.app-select-option-label { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.app-select-check { width: 16px; height: 16px; color: var(--brand-2); flex-shrink: 0; }

/* size */
.app-select.sm .app-select-trigger { min-height: 36px; padding-left: 12px; font-size: 13px; }

/* animation */
.app-select-menu-enter-active, .app-select-menu-leave-active {
  transition: opacity 180ms ease, transform 180ms cubic-bezier(.2,.8,.2,1);
  transform-origin: inherit;
}
.app-select-menu-enter-from, .app-select-menu-leave-to {
  opacity: 0;
  transform: translateY(-4px) scale(.98);
}
</style>
