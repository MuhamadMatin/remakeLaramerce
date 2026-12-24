<template>
  <!-- Filter -->
  <div ref="wrapperRef" class="relative shrink-0">
    <button
      type="button"
      class="relative inline-flex items-center justify-center rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 hover:text-gray-800 cursor-pointer"
      :class="activeFilterCount > 0 ? 'text-gray-900' : ''"
      title="Filter"
      @click="emit('toggle')"
    >
      <Icon icon="lucide:filter" class="h-5 w-5" />
      <span
        v-if="activeFilterCount > 0"
        class="absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-gray-900 px-1 text-[10px] font-bold leading-none text-white"
      >
        {{ activeFilterCount }}
      </span>
    </button>

    <!-- Popup -->
    <div
      v-show="isOpen"
      class="absolute right-0 z-30 mt-2 w-72 origin-top-right rounded-xl border border-gray-200 bg-white p-3 shadow-xl md:w-80"
    >
      <p
        class="px-1 pb-2 pt-0.5 text-[11px] font-semibold uppercase tracking-wider text-gray-400"
      >
        Filters
      </p>

      <div class="space-y-3">
        <!-- Custom filters -->
        <slot name="filters" :form="form" />

        <!-- Deleted records -->
        <div v-if="showDeletedFilter" class="space-y-1.5">
          <label
            class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
          >
            Deleted records
          </label>
          <div class="relative">
            <select
              v-model="form.deleted_records"
              class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
            >
              <option value="">Without deleted records</option>
              <option value="with">With deleted records</option>
              <option value="only">Only deleted records</option>
            </select>
            <Icon
              icon="lucide:chevron-down"
              class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
            />
          </div>
        </div>

        <!-- Date range -->
        <div v-if="showDateFilter" class="space-y-1.5">
          <label
            class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
          >
            {{ dateFilterLabel }}
          </label>
          <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
            <div>
              <label class="mb-1 block text-xs font-medium text-gray-400">
                From
              </label>
              <input
                v-model="form.date_from"
                type="date"
                class="block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
              />
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-gray-400">
                To
              </label>
              <input
                v-model="form.date_to"
                type="date"
                class="block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div
        class="mt-3 flex flex-wrap items-center justify-end gap-2 border-t border-gray-100 pt-2.5"
      >
        <button
          type="button"
          class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-red-500 transition hover:bg-red-50 hover:text-red-600 cursor-pointer"
          @click="handleReset"
        >
          Reset
        </button>
        <button
          type="button"
          class="rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white shadow-xs transition hover:bg-gray-700 cursor-pointer"
          @click="handleApply"
        >
          Apply
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { Icon } from "@iconify/vue";

// Props
const props = defineProps({
  form: {
    type: Object,
    required: true,
  },
  isOpen: {
    type: Boolean,
    default: false,
  },
  showDeletedFilter: {
    type: Boolean,
    default: false,
  },
  showDateFilter: {
    type: Boolean,
    default: true,
  },
  dateFilterLabel: {
    type: String,
    default: "Date",
  },
});

// Emits
const emit = defineEmits({
  toggle: null,
  close: null,
  apply: null,
  reset: null,
  log: null,
});

// State
const wrapperRef = ref(null);

// Active count
const activeFilterCount = computed(() => {
  return Object.entries(props.form).filter(
    ([filterKey, filterValue]) =>
      filterKey !== "search" &&
      filterValue !== "" &&
      filterValue !== null &&
      filterValue !== undefined,
  ).length;
});

// Handlers
function handleApply() {
  if (
    props.form.date_from &&
    props.form.date_to &&
    props.form.date_from > props.form.date_to
  ) {
    emit("log", {
      level: "warn",
      source: "Filter",
      action: "apply",
      message: "Tanggal From lebih besar daripada tanggal To.",
      details: {
        dateFrom: props.form.date_from,
        dateTo: props.form.date_to,
      },
    });
  }
  emit("apply");
  emit("close");
}

function handleReset() {
  emit("reset");
  emit("close");
}

// Outside click
function handleDocumentClick(clickEvent) {
  if (
    props.isOpen &&
    wrapperRef.value &&
    !wrapperRef.value.contains(clickEvent.target)
  ) {
    emit("close");
  }
}

onMounted(() => {
  document.addEventListener("click", handleDocumentClick);
});

onUnmounted(() => {
  document.removeEventListener("click", handleDocumentClick);
});
</script>
