<template>
  <!-- Result counts -->
  <span class="flex gap-1 text-xs text-ink-muted md:text-sm">
    Showing
    <p class="font-medium text-ink-label">{{ safeFrom }}</p>
    to
    <p class="font-medium text-ink-label">{{ safeTo }}</p>
    of
    <p class="font-medium text-ink-label">{{ safeTotal }}</p>
    results
  </span>
</template>

<script setup>
import { computed } from "vue";

// Props
const props = defineProps({
  from: {
    type: Number,
    default: 0,
  },
  to: {
    type: Number,
    default: 0,
  },
  totalRows: {
    type: Number,
    default: 0,
  },
});

// Normalized values
const safeTotal = computed(() => Math.max(0, Number(props.totalRows) || 0));
const safeFrom = computed(() =>
  safeTotal.value === 0 ? 0 : Math.max(0, Number(props.from) || 0),
);
const safeTo = computed(() =>
  safeTotal.value === 0 ? 0 : Math.max(0, Number(props.to) || 0),
);
</script>
