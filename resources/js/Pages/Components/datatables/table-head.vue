<template>
  <!-- Table head -->
  <thead class="border-b border-strong bg-surface">
    <tr>
      <!-- Checkbox -->
      <th
        v-if="checkable"
        scope="col"
        class="w-10 px-3 py-3 md:w-12 md:px-4 md:py-3.5 lg:px-6"
      >
        <input
          type="checkbox"
          class="h-4 w-4 rounded border-input bg-input text-primary accent-primary focus:ring-0 focus:outline-none cursor-pointer"
          :checked="allSelected"
          :indeterminate="someSelected && !allSelected"
          @change="handleToggleAll"
        />
      </th>

      <!-- Row number -->
      <th
        v-if="showRowNumber"
        scope="col"
        class="w-12 px-3 py-3 text-left font-semibold text-ink-strong md:px-4 md:py-3.5 lg:px-6"
      >
        No
      </th>

      <!-- Columns -->
      <th
        v-for="columnItem in columns"
        :key="columnItem.key"
        scope="col"
        class="px-3 py-3 font-semibold text-ink-strong whitespace-nowrap md:px-4 md:py-3.5 lg:px-6"
        :class="[
          columnItem.align === 'right' ? 'text-right' : 'text-left',
          columnItem.type === 'image' ? 'h-full w-48' : '',
        ]"
      >
        <button
          v-if="isColumnSortable(columnItem)"
          type="button"
          class="group inline-flex items-center gap-1 font-semibold text-ink-strong transition hover:text-heading cursor-pointer"
          @click="handleSort(columnItem)"
        >
          <span>{{ columnItem.label }}</span>
          <Icon
            v-if="sortKey === columnItem.key && sortDir === 'asc'"
            icon="lucide:chevron-up"
            class="h-3.5 w-3.5 text-ink"
          />
          <Icon
            v-else-if="sortKey === columnItem.key"
            icon="lucide:chevron-down"
            class="h-3.5 w-3.5 text-ink"
          />
          <Icon
            v-else
            icon="lucide:chevron-down"
            class="h-3.5 w-3.5 text-ink-subtle group-hover:text-ink-secondary"
          />
        </button>
        <span v-else>{{ columnItem.label }}</span>
      </th>

      <!-- Actions -->
      <th
        v-if="showActions"
        scope="col"
        class="sticky right-0 z-10 w-14 bg-surface px-3 py-3 text-right font-semibold text-ink-strong shadow-[-6px_0_10px_-4px_rgba(0,0,0,0.06)] md:w-auto md:px-4 md:py-3.5 lg:px-6"
      >
        <span class="sr-only">Actions</span>
      </th>
    </tr>
  </thead>
</template>

<script setup>
import { Icon } from "@iconify/vue";

// Props
const props = defineProps({
  columns: {
    type: Array,
    default: () => [],
  },
  checkable: {
    type: Boolean,
    default: true,
  },
  showRowNumber: {
    type: Boolean,
    default: false,
  },
  showActions: {
    type: Boolean,
    default: true,
  },
  allSelected: {
    type: Boolean,
    default: false,
  },
  someSelected: {
    type: Boolean,
    default: false,
  },
  sortKey: {
    type: String,
    default: null,
  },
  sortDir: {
    type: String,
    default: "asc",
  },
});

// Emits
const emit = defineEmits({
  "toggle-all": null,
  sort: null,
});

// Sort check
function isColumnSortable(columnItem) {
  if (columnItem.sortable === true) return true;
  if (columnItem.sortable === false) return false;
  return columnItem.type !== "image";
}

// Handlers
function handleToggleAll(changeEvent) {
  emit("toggle-all", changeEvent.target.checked);
}

function handleSort(columnItem) {
  if (!isColumnSortable(columnItem)) return;
  const nextDirection =
    props.sortKey === columnItem.key && props.sortDir === "asc"
      ? "desc"
      : "asc";
  emit("sort", {
    key: columnItem.key,
    direction: nextDirection,
  });
}
</script>
