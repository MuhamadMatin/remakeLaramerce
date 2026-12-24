<template>
  <!-- Selection bar -->
  <div
    v-if="selectedCount > 0"
    class="flex flex-col gap-2 border-t border-strong px-3.5 py-2.5 text-sm md:flex-row md:items-center md:justify-between md:px-4 md:py-3 lg:px-6"
  >
    <p class="font-medium text-ink-secondary">
      {{ selectedCount }} records selected
    </p>

    <div class="flex items-center gap-4">
      <button
        type="button"
        class="font-medium text-ink transition hover:text-ink-label cursor-pointer"
        @click="emit('select-all')"
      >
        Select all {{ totalRows }}
      </button>
      <button
        type="button"
        class="font-medium text-danger transition hover:opacity-80 cursor-pointer"
        @click="emit('clear-selection')"
      >
        Deselect all
      </button>
    </div>
  </div>
</template>

<script setup>
// Props
defineProps({
  selectedCount: {
    type: Number,
    default: 0,
  },
  totalRows: {
    type: Number,
    default: 0,
  },
});

// Emits
const emit = defineEmits({
  "select-all": null,
  "clear-selection": null,
});
</script>
