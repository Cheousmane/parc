<template>
  <Link :href="href" @click="$emit('navigate')"
    :aria-current="active ? 'page' : undefined"
    :class="['nav-link text-[14px] py-2.5', active ? 'nav-link-active' : '']">
    <span class="flex-1 truncate">{{ label }}</span>
    <span v-if="badge" class="badge text-[10.5px] px-1.5" :class="active ? 'badge-brand' : 'badge-warning'">{{ badge }}</span>
  </Link>
</template>

<script>
import { Link } from '@inertiajs/vue3';

export default {
  name: 'MobileLink',
  components: { Link },
  emits: ['navigate'],
  props: {
    href: String,
    label: String,
    active: Boolean,
    badge: [Number, String],
  },
};
</script>
