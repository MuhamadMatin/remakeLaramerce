<template>
  <!-- Per page -->
  <div
    class="flex items-center rounded-lg border border-strong bg-surface px-3.5 py-2 text-sm text-ink-secondary shadow-xs"
  >
    <span class="font-medium text-ink-muted">Per page</span>
    <div class="relative flex items-center">
      <select
        :value="perPage"
        class="cursor-pointer appearance-none border-0 bg-transparent py-0 pl-1.5 pr-6 text-sm font-medium text-ink-label focus:outline-none focus:ring-0"
        @change="handleChange"
      >
        <option
          v-for="perPageOption in options"
          :key="perPageOption"
          :value="perPageOption"
        >
          {{ perPageOption }}
        </option>
      </select>
      <Icon
        icon="lucide:chevron-down"
        class="pointer-events-none absolute right-0 h-4 w-4 text-ink-subtle"
      />
    </div>
  </div>
</template>

<script setup>
import { Icon } from "@iconify/vue";

// Props
defineProps({
  perPage: {
    type: Number,
    default: 10,
  },
  options: {
    type: Array,
    default: () => [10, 25, 50, 100],
  },
});

// Emits
const emit = defineEmits({
  change: null,
});

// Handler
function handleChange(changeEvent) {
  const nextPerPage = Number(changeEvent.target.value);
  if (!Number.isNaN(nextPerPage) && nextPerPage > 0) {
    emit("change", nextPerPage);
  }
}
</script>
