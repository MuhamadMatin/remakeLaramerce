<template>
  <!-- Pagination -->
  <nav
    class="inline-flex shrink-0 items-center divide-x divide-gray-200 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-xs"
    aria-label="Pagination"
  >
    <!-- Prev -->
    <button
      type="button"
      :disabled="currentPage <= 1"
      class="flex h-8 w-8 items-center justify-center text-gray-500 transition hover:bg-gray-50 enabled:cursor-pointer disabled:cursor-not-allowed disabled:opacity-40 md:h-9 md:w-9"
      title="Previous"
      @click="goToPage(currentPage - 1)"
    >
      <Icon icon="lucide:chevron-left" class="h-4 w-4" />
    </button>

    <!-- Numbers -->
    <template v-for="(pageItem, pageIndex) in pageItems" :key="pageIndex">
      <span
        v-if="pageItem === '…'"
        class="flex h-8 min-w-8 items-center justify-center px-2 text-xs text-gray-400 select-none md:h-9 md:min-w-9 md:text-sm"
      >
        …
      </span>
      <button
        v-else
        type="button"
        class="flex h-8 min-w-8 items-center justify-center px-2.5 text-xs font-medium transition cursor-pointer md:h-9 md:min-w-9 md:px-3 md:text-sm"
        :class="
          pageItem === currentPage
            ? 'bg-gray-900 font-semibold text-white shadow-xs'
            : 'text-gray-700 hover:bg-gray-50'
        "
        @click="goToPage(pageItem)"
      >
        {{ pageItem }}
      </button>
    </template>

    <!-- Next -->
    <button
      type="button"
      :disabled="currentPage >= lastPage"
      class="flex h-8 w-8 items-center justify-center text-gray-500 transition hover:bg-gray-50 enabled:cursor-pointer disabled:cursor-not-allowed disabled:opacity-40 md:h-9 md:w-9"
      title="Next"
      @click="goToPage(currentPage + 1)"
    >
      <Icon icon="lucide:chevron-right" class="h-4 w-4" />
    </button>
  </nav>
</template>

<script setup>
import { computed } from "vue";
import { Icon } from "@iconify/vue";

// Props
const props = defineProps({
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
  "page-change": null,
});

// Page items
const pageItems = computed(() => {
  const totalPages = Math.max(1, props.lastPage);
  const activePage = Math.min(Math.max(1, props.currentPage), totalPages);
  if (totalPages <= 7) {
    return Array.from({ length: totalPages }, (_, pageIndex) => pageIndex + 1);
  }
  const paginationArray = [1];
  let startPage = Math.max(2, activePage - 1);
  let endPage = Math.min(totalPages - 1, activePage + 1);
  if (activePage <= 3) {
    startPage = 2;
    endPage = 5;
  }
  if (activePage >= totalPages - 2) {
    startPage = totalPages - 4;
    endPage = totalPages - 1;
  }
  if (startPage > 2) paginationArray.push("…");
  for (let pageNumber = startPage; pageNumber <= endPage; pageNumber++) {
    paginationArray.push(pageNumber);
  }
  if (endPage < totalPages - 1) paginationArray.push("…");
  paginationArray.push(totalPages);
  return paginationArray;
});

// Navigation
function goToPage(targetPageNumber) {
  if (
    typeof targetPageNumber !== "number" ||
    targetPageNumber < 1 ||
    targetPageNumber > props.lastPage ||
    targetPageNumber === props.currentPage
  ) {
    return;
  }
  emit("page-change", targetPageNumber);
}
</script>
