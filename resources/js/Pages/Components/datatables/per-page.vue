<template>
  <!-- Per page -->
  <div
    class="flex items-center rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs text-gray-600 shadow-xs md:text-sm"
  >
    <span class="font-medium text-gray-500">Per page</span>
    <div class="relative flex items-center">
      <select
        :value="perPage"
        class="cursor-pointer appearance-none border-0 bg-transparent py-0 pl-1.5 pr-5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-0 md:text-sm"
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
        class="pointer-events-none absolute right-0 h-3.5 w-3.5 text-gray-400"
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
