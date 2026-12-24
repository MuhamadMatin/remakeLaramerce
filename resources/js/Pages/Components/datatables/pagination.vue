<template>
  <!-- Pagination -->
  <nav
    class="inline-flex shrink-0 items-center divide-x divide-strong overflow-hidden rounded-lg border border-strong bg-surface shadow-xs"
    aria-label="Pagination"
  >
    <!-- Prev -->
    <button
      type="button"
      :disabled="currentPage <= 1"
      class="flex h-9 w-9 items-center justify-center text-ink-muted transition hover:bg-hover enabled:cursor-pointer disabled:cursor-not-allowed disabled:opacity-40"
      title="Previous"
      @click="goToPage(currentPage - 1)"
    >
      <Icon icon="lucide:chevron-left" class="h-4 w-4" />
    </button>

    <!-- Numbers -->
    <template v-for="(pageItem, pageIndex) in pageItems" :key="pageIndex">
      <span
        v-if="pageItem === '…'"
        class="flex h-9 min-w-9 items-center justify-center px-2.5 text-sm text-ink-subtle select-none"
      >
        …
      </span>
      <button
        v-else
        type="button"
        class="flex h-9 min-w-9 items-center justify-center px-3 text-sm font-medium transition cursor-pointer"
        :class="
          pageItem === currentPage
            ? 'bg-primary font-semibold text-primary-ink shadow-xs'
            : 'text-ink-label hover:bg-hover'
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
      class="flex h-9 w-9 items-center justify-center text-ink-muted transition hover:bg-hover enabled:cursor-pointer disabled:cursor-not-allowed disabled:opacity-40"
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
