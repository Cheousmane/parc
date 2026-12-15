<template>
  <Link :href="href"
    :aria-current="active ? 'page' : undefined"
    :title="expanded ? undefined : label"
    :class="['nav-link', active ? 'nav-link-active' : '', expanded ? '' : 'nav-link-collapsed']">
    <span class="nav-icon">
      <slot />
    </span>
    <span v-show="expanded" class="flex-1 truncate">{{ label }}</span>
    <span v-if="badge && expanded" class="badge text-[10.5px] px-1.5"
      :class="active ? 'badge-brand' : 'badge-warning'">{{ badge }}</span>
    <span v-if="badge && !expanded"
      class="absolute top-1 right-1 min-w-[16px] h-[16px] px-1 rounded-full grid place-items-center text-[9px] font-bold"
      style="background: var(--warning-soft); color: var(--warning)">{{ badge }}</span>
  </Link>
</template>

<script>
import { Link } from '@inertiajs/vue3';

export default {
  name: 'NavLink',
  components: { Link },
  props: {
    href: String,
    label: String,
    expanded: Boolean,
    active: Boolean,
    badge: [Number, String],
  },
};
</script>
