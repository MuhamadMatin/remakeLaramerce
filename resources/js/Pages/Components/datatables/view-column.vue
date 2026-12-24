<template>
  <!-- View column -->
  <div ref="wrapperRef" class="relative shrink-0">
    <button
      type="button"
      class="inline-flex items-center justify-center rounded-lg p-2 text-ink-muted transition hover:bg-elevated hover:text-ink-strong cursor-pointer"
      title="Columns"
      @click="emit('toggle')"
    >
      <Icon icon="lucide:columns-3" class="h-5 w-5" />
    </button>

    <!-- Dropdown -->
    <div
      v-show="isOpen"
      class="absolute right-0 z-30 mt-2 w-56 origin-top-right rounded-xl border border-strong bg-surface p-2 shadow-xl"
    >
      <p
        class="px-2 pb-1.5 pt-1 text-[11px] font-semibold uppercase tracking-wider text-ink-subtle"
      >
        Tampilkan Kolom
      </p>
      <label
        v-for="columnItem in toggleableColumns"
        :key="columnItem.key"
        class="flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-1.5 text-sm text-ink-label transition hover:bg-hover"
      >
        <input
          v-model="localVisibleKeys"
          type="checkbox"
          :value="columnItem.key"
          class="h-4 w-4 rounded border-input bg-input text-primary accent-primary focus:ring-focus"
        />
        {{ columnItem.label }}
      </label>
      <div
        class="mt-2 flex flex-wrap items-center justify-end gap-2 border-t border-subtle pt-2"
      >
        <button
          type="button"
          class="rounded-lg border border-input bg-surface px-4 py-2 text-sm font-medium text-danger transition hover:bg-danger-surface cursor-pointer"
          @click="resetColumns"
        >
          Reset
        </button>
        <button
          type="button"
          :disabled="localVisibleKeys.length === 0"
          class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-ink transition enabled:hover:bg-primary-hover disabled:opacity-40 cursor-pointer disabled:cursor-not-allowed"
          @click="applyColumns"
        >
          Apply
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from "vue";
import { Icon } from "@iconify/vue";

// Props
const props = defineProps({
  columns: {
    type: Array,
    required: true,
  },
  routeName: {
    type: String,
    default: "",
  },
  rememberColumns: {
    type: Boolean,
    default: true,
  },
  isOpen: {
    type: Boolean,
    default: false,
  },
});

// Emits
const emit = defineEmits({
  toggle: null,
  close: null,
  "update:visibleKeys": null,
  log: null,
});

// State
const wrapperRef = ref(null);

const storageKey = computed(
  () => `datatable:columns:${props.routeName || "default"}`,
);

const toggleableColumns = computed(() =>
  props.columns.filter((columnItem) => columnItem.locked !== true),
);

function getDefaultVisibleKeys(columnList = props.columns) {
  return columnList
    .filter((columnItem) => columnItem.visible !== false)
    .map((columnItem) => columnItem.key);
}

function loadInitialVisibleKeys() {
  if (props.rememberColumns && typeof window !== "undefined") {
    try {
      const rawStored = window.localStorage.getItem(storageKey.value);
      const parsedKeys = JSON.parse(rawStored || "null");
      if (Array.isArray(parsedKeys) && parsedKeys.length > 0) {
        const validKeySet = new Set(
          props.columns.map((columnItem) => columnItem.key),
        );
        const lockedKeys = props.columns
          .filter(
            (columnItem) =>
              columnItem.locked === true && columnItem.visible !== false,
          )
          .map((columnItem) => columnItem.key);
        const filteredKeys = parsedKeys.filter((columnKey) =>
          validKeySet.has(columnKey),
        );
        const mergedKeys = [...new Set([...lockedKeys, ...filteredKeys])];
        if (mergedKeys.length > 0) return mergedKeys;
      }
    } catch (storageError) {
      emit("log", {
        level: "error",
        source: "Columns",
        action: "loadStorage",
        message: "Gagal membaca konfigurasi kolom dari localStorage.",
        details: {
          storageKey: storageKey.value,
          errorMessage: storageError?.message,
        },
      });
    }
  }
  return getDefaultVisibleKeys();
}

const localVisibleKeys = ref(loadInitialVisibleKeys());
let knownColumnKeys = new Set(
  props.columns.map((columnItem) => columnItem.key),
);

// Sync initial & dynamic columns
emit("update:visibleKeys", [...localVisibleKeys.value]);

watch(
  () => props.columns,
  (nextColumns) => {
    const nextKeySet = new Set(nextColumns.map((columnItem) => columnItem.key));
    const addedKeys = nextColumns
      .filter(
        (columnItem) =>
          !knownColumnKeys.has(columnItem.key) && columnItem.visible !== false,
      )
      .map((columnItem) => columnItem.key);

    const updatedKeys = [
      ...new Set([
        ...localVisibleKeys.value.filter((columnKey) =>
          nextKeySet.has(columnKey),
        ),
        ...addedKeys,
      ]),
    ];

    knownColumnKeys = nextKeySet;
    localVisibleKeys.value =
      updatedKeys.length > 0 ? updatedKeys : getDefaultVisibleKeys(nextColumns);
    emit("update:visibleKeys", [...localVisibleKeys.value]);
  },
  { deep: true },
);

watch(
  localVisibleKeys,
  (nextKeys) => {
    emit("update:visibleKeys", [...nextKeys]);
  },
  { deep: true },
);

// Handlers
function applyColumns() {
  if (localVisibleKeys.value.length === 0) {
    emit("log", {
      level: "warn",
      source: "Columns",
      action: "apply",
      message: "Minimal 1 kolom harus dipilih.",
    });
    return;
  }

  if (props.rememberColumns && typeof window !== "undefined") {
    try {
      window.localStorage.setItem(
        storageKey.value,
        JSON.stringify(localVisibleKeys.value),
      );
    } catch (storageError) {
      emit("log", {
        level: "error",
        source: "Columns",
        action: "saveStorage",
        message: "Gagal menyimpan konfigurasi kolom ke localStorage.",
        details: {
          storageKey: storageKey.value,
          errorMessage: storageError?.message,
        },
      });
    }
  }

  emit("update:visibleKeys", [...localVisibleKeys.value]);
  emit("close");
}

function resetColumns() {
  localVisibleKeys.value = getDefaultVisibleKeys();
  if (props.rememberColumns && typeof window !== "undefined") {
    try {
      window.localStorage.removeItem(storageKey.value);
    } catch (storageError) {
      emit("log", {
        level: "error",
        source: "Columns",
        action: "removeStorage",
        message: "Gagal mereset konfigurasi kolom di localStorage.",
        details: {
          storageKey: storageKey.value,
          errorMessage: storageError?.message,
        },
      });
    }
  }

  emit("update:visibleKeys", [...localVisibleKeys.value]);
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
