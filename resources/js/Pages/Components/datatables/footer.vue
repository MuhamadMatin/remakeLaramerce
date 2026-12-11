<template>
  <!-- Footer -->
  <div
    class="flex flex-col gap-3 border-t border-gray-200 px-3.5 py-3 md:flex-row md:items-center md:justify-between md:px-4 md:py-3.5 lg:px-6 lg:py-4"
  >
    <Info :from="from" :to="to" :total-rows="totalRows" />

    <!-- Controls -->
    <div
      class="flex w-full items-center justify-between gap-3 md:w-auto md:justify-end md:gap-4"
    >
      <PerPage
        :per-page="perPage"
        :options="perPageOptions"
        @change="emit('per-page-change', $event)"
      />

      <Pagination
        :current-page="currentPage"
        :last-page="lastPage"
        @page-change="emit('page-change', $event)"
      />
    </div>
  </div>
</template>

<script setup>
import Info from "./info.vue";
import PerPage from "./per-page.vue";
import Pagination from "./pagination.vue";

// Props
defineProps({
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
  perPage: {
    type: Number,
    default: 10,
  },
  perPageOptions: {
    type: Array,
    default: () => [10, 25, 50, 100],
  },
  currentPage: {
    type: Number,
    default: 1,
  },
  lastPage: {
    type: Number,
    default: 1,
  },
});

// Emits
const emit = defineEmits({
  "per-page-change": null,
  "page-change": null,
});
</script>
