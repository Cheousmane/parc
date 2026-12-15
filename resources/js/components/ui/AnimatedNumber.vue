<template>
  <span
    ref="el"
    class="tnum"
    :aria-label="accessibleLabel"
  >
    <span aria-hidden="true">{{ formatted }}</span>
  </span>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
  value: { type: [Number, String], default: 0 },
  duration: { type: Number, default: 600 },
  decimals: { type: Number, default: 0 },
  locale: { type: String, default: 'fr-FR' },
  startOnVisible: { type: Boolean, default: true },
  delay: { type: Number, default: 0 },
});

const el = ref(null);
const displayValue = ref(0);
const hasStarted = ref(false);
let rafId = null;
let timeoutId = null;
let observer = null;

const numericValue = computed(() => {
  const n = Number(props.value);
  return Number.isFinite(n) ? n : 0;
});

const formatted = computed(() => {
  return new Intl.NumberFormat(props.locale, {
    minimumFractionDigits: props.decimals,
    maximumFractionDigits: props.decimals,
  }).format(displayValue.value);
});

const accessibleLabel = computed(() => {
  return new Intl.NumberFormat(props.locale, {
    minimumFractionDigits: props.decimals,
    maximumFractionDigits: props.decimals,
  }).format(numericValue.value);
});

function easeOutExpo(t) {
  return t === 1 ? 1 : 1 - Math.pow(2, -10 * t);
}

function prefersReducedMotion() {
  return typeof window !== 'undefined'
    && window.matchMedia
    && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function stopAnimation() {
  if (rafId) {
    cancelAnimationFrame(rafId);
    rafId = null;
  }
  if (timeoutId) {
    clearTimeout(timeoutId);
    timeoutId = null;
  }
}

function animateTo(target, from = displayValue.value) {
  stopAnimation();
  const end = Number(target) || 0;
  const start = Number(from) || 0;

  if (prefersReducedMotion() || props.duration <= 0 || start === end) {
    displayValue.value = end;
    return;
  }

  const duration = Math.max(120, props.duration);
  const startTime = performance.now();

  const tick = (now) => {
    const progress = Math.min((now - startTime) / duration, 1);
    const eased = easeOutExpo(progress);
    const next = start + (end - start) * eased;
    displayValue.value = props.decimals > 0 ? next : Math.round(next);
    if (progress < 1) {
      rafId = requestAnimationFrame(tick);
    } else {
      displayValue.value = end;
      rafId = null;
    }
  };

  rafId = requestAnimationFrame(tick);
}

function startAnimation(fromZero = true) {
  if (hasStarted.value) return;
  hasStarted.value = true;
  const run = () => animateTo(numericValue.value, fromZero ? 0 : displayValue.value);
  if (props.delay > 0) {
    timeoutId = setTimeout(run, props.delay);
  } else {
    run();
  }
}

function setupObserver() {
  if (!props.startOnVisible || typeof IntersectionObserver === 'undefined') {
    startAnimation(true);
    return;
  }
  observer = new IntersectionObserver((entries) => {
    const entry = entries[0];
    if (entry && entry.isIntersecting) {
      startAnimation(true);
      observer?.disconnect();
      observer = null;
    }
  }, { threshold: 0.2 });
  if (el.value) observer.observe(el.value);
}

watch(numericValue, (next, prev) => {
  if (!hasStarted.value) {
    // Will animate when visible; keep target in sync.
    displayValue.value = 0;
    return;
  }
  animateTo(next, displayValue.value);
});

onMounted(() => {
  displayValue.value = 0;
  setupObserver();
});

onBeforeUnmount(() => {
  stopAnimation();
  if (observer) {
    observer.disconnect();
    observer = null;
  }
});
</script>
