<template>
  <!-- Table body -->
  <tbody
    class="divide-y divide-subtle bg-surface"
    :class="{ 'pointer-events-none': isTableLoading }"
  >
    <!-- Skeleton -->
    <template v-if="isTableLoading">
      <tr
        v-for="skeletonIndex in skeletonRows"
        :key="`skeleton-${skeletonIndex}`"
      >
        <td
          v-if="checkable"
          class="px-3 py-3 md:px-4 md:py-3.5 lg:px-6 lg:py-4"
        >
          <div class="h-4 w-4 rounded bg-skeleton animate-pulse" />
        </td>

        <td
          v-if="showRowNumber"
          class="px-3 py-3 md:px-4 md:py-3.5 lg:px-6 lg:py-4"
        >
          <div class="h-4 w-6 rounded bg-skeleton animate-pulse" />
        </td>

        <td
          v-for="(columnItem, columnIndex) in columns"
          :key="columnItem.key"
          class="px-3 py-3 md:px-4 md:py-3.5 lg:px-6 lg:py-4"
          :class="cellClasses(columnItem, columnIndex)"
        >
          <div
            v-if="columnItem.type === 'image'"
            class="aspect-square w-24 shrink-0 rounded-md bg-skeleton animate-pulse"
          />
          <div
            v-else
            class="h-4 rounded bg-skeleton animate-pulse"
            :class="skeletonBarWidth(columnIndex, skeletonIndex)"
          />
        </td>

        <td
          v-if="showActions"
          class="sticky right-0 z-10 whitespace-nowrap bg-surface px-3 py-3 text-right shadow-2xs md:px-4 md:py-3.5 lg:px-6 lg:py-4"
        >
          <div class="flex justify-end md:hidden">
            <div class="h-9 w-9 rounded-lg bg-skeleton animate-pulse" />
          </div>
          <div class="hidden items-center justify-end gap-2 md:flex">
            <div class="h-8 w-16 rounded-lg bg-skeleton animate-pulse" />
            <div class="h-8 w-16 rounded-lg bg-skeleton animate-pulse" />
          </div>
        </td>
      </tr>
    </template>

    <!-- Empty state -->
    <tr v-else-if="rows.length === 0">
      <td
        :colspan="totalColspan"
        class="px-4 py-16 text-center text-xs text-ink-subtle md:text-sm lg:px-6"
      >
        <slot name="empty">
          {{ emptyText }}
        </slot>
      </td>
    </tr>

    <!-- Data rows -->
    <template v-else>
      <template
        v-for="(rowItem, rowIndex) in rows"
        :key="rowItem[rowKey] ?? rowIndex"
      >
        <tr
          class="group transition-colors hover:bg-hover"
          :class="isRowSelected(rowItem) ? 'bg-elevated' : ''"
        >
        <!-- Checkbox -->
        <td
          v-if="checkable"
          class="px-3 py-3 md:px-4 md:py-3.5 lg:px-6 lg:py-4"
        >
          <input
            type="checkbox"
            :checked="isRowSelected(rowItem)"
            class="h-4 w-4 rounded border-input bg-input text-primary accent-primary focus:ring-0 focus:outline-none cursor-pointer"
            @change="emit('toggle-row', rowItem[rowKey])"
          />
        </td>

        <!-- Row number -->
        <td
          v-if="showRowNumber"
          class="px-3 py-3 text-ink-muted md:px-4 md:py-3.5 lg:px-6 lg:py-4"
        >
          {{ rowNumber(rowIndex) }}
        </td>

        <!-- Cells -->
        <td
          v-for="(columnItem, columnIndex) in columns"
          :key="columnItem.key"
          class="px-3 py-3 md:px-4 md:py-3.5 lg:px-6 lg:py-4"
          :class="cellClasses(columnItem, columnIndex)"
          :title="cellTitle(rowItem, columnItem)"
        >
          <slot
            :name="`cell-${columnItem.key}`"
            :row="rowItem"
            :value="getCellValue(rowItem, columnItem)"
            :column="columnItem"
            :index="rowIndex"
            :src="
              columnItem.type === 'image'
                ? resolveImageSrc(getCellValue(rowItem, columnItem), columnItem)
                : undefined
            "
          >
            <a
              v-if="
                columnItem.type === 'image' &&
                resolveImageSrc(getCellValue(rowItem, columnItem), columnItem)
              "
              :href="
                resolveImageSrc(getCellValue(rowItem, columnItem), columnItem)
              "
              target="_blank"
              rel="noopener noreferrer"
              class="inline-block shrink-0"
              @click.stop
            >
              <img
                :src="
                  resolveImageSrc(getCellValue(rowItem, columnItem), columnItem)
                "
                :alt="columnItem.label"
                class="aspect-square w-24 shrink-0 rounded-md border border-strong bg-elevated object-cover transition hover:opacity-80 md:w-32 lg:w-48"
                loading="lazy"
                @error="handleImageError($event, columnItem, rowItem)"
              />
            </a>
            <div
              v-else-if="columnItem.type === 'image'"
              class="flex aspect-square w-24 shrink-0 items-center justify-center rounded-md border border-strong bg-elevated text-ink-subtle md:w-32 lg:w-48"
            >
              <Icon icon="lucide:image-off" class="h-4 w-4 md:h-5 md:w-5" />
            </div>

            <template v-else>
              {{ formatCell(getCellValue(rowItem, columnItem), columnItem) }}
            </template>
          </slot>
        </td>

        <!-- Actions -->
        <Action
          v-if="showActions"
          :row="rowItem"
          :row-key="rowKey"
          :is-selected="isRowSelected(rowItem)"
          :is-menu-open="openActionRowId === rowItem[rowKey]"
          :is-admin="isAdmin"
          :hard-deletable="hardDeletable"
          :edit-route="editRoute"
          :delete-route="deleteRoute"
          :hard-delete-route="hardDeleteRoute"
          :reset-password-route="resetPasswordRoute"
          @toggle-menu="emit('toggle-action-menu', rowItem[rowKey])"
          @close-menu="emit('close-action-menu', rowItem[rowKey])"
          @delete="emit('delete-row', $event)"
          @hard-delete="emit('hard-delete-row', $event)"
          @reset-password="emit('reset-password-row', $event)"
          @log="emit('log', $event)"
        >
          <template v-if="$slots['row-actions']" #row-actions="slotProps">
            <slot name="row-actions" v-bind="slotProps" />
          </template>
          <template
            v-if="$slots['row-actions-mobile']"
            #row-actions-mobile="slotProps"
          >
            <slot name="row-actions-mobile" v-bind="slotProps" />
          </template>
        </Action>
        </tr>

        <!-- Sub-row -->
        <tr
          v-if="$slots['row-subrow']"
          class="border-b-2 border-strong transition-colors"
          :class="isRowSelected(rowItem) ? 'bg-elevated' : 'bg-surface'"
        >
          <td :colspan="totalColspan" class="p-0">
            <slot
              name="row-subrow"
              :row="rowItem"
              :index="rowIndex"
              :colspan="totalColspan"
              :is-selected="isRowSelected(rowItem)"
            />
          </td>
        </tr>
      </template>
    </template>
  </tbody>
</template>

<script setup>
import { computed } from "vue";
import { Icon } from "@iconify/vue";
import Action from "./action.vue";

// Props
const props = defineProps({
  columns: {
    type: Array,
    default: () => [],
  },
  rows: {
    type: Array,
    default: () => [],
  },
  rowKey: {
    type: String,
    default: "id",
  },
  selectedKeys: {
    type: Array,
    default: () => [],
  },
  isTableLoading: {
    type: Boolean,
    default: false,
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
  currentPage: {
    type: Number,
    default: 1,
  },
  perPage: {
    type: Number,
    default: 10,
  },
  imageBaseUrl: {
    type: String,
    default: "",
  },
  emptyText: {
    type: String,
    default: "Tidak ada data yang cocok dengan filter / pencarian.",
  },
  openActionRowId: {
    type: [String, Number],
    default: null,
  },
  isAdmin: {
    type: Boolean,
    default: false,
  },
  hardDeletable: {
    type: Boolean,
    default: true,
  },
  editRoute: {
    type: [String, Function],
    default: null,
  },
  deleteRoute: {
    type: [String, Function],
    default: null,
  },
  hardDeleteRoute: {
    type: [String, Function],
    default: null,
  },
  resetPasswordRoute: {
    type: [String, Function],
    default: null,
  },
});

// Emits
const emit = defineEmits({
  "toggle-row": null,
  "toggle-action-menu": null,
  "close-action-menu": null,
  "delete-row": null,
  "hard-delete-row": null,
  "reset-password-row": null,
  log: null,
});

// Skeleton
const skeletonRows = computed(() => {
  const rowCount = props.rows && props.rows.length > 0 ? props.rows.length : 5;
  return Array.from({ length: Math.min(rowCount, 10) }, (_, index) => index);
});

function skeletonBarWidth(columnIndex, skeletonIndex) {
  const widths = ["w-3/4", "w-1/2", "w-4/5", "w-2/3", "w-3/5"];
  return widths[(columnIndex + skeletonIndex) % widths.length];
}

// Colspan
const totalColspan = computed(
  () =>
    props.columns.length +
    (props.checkable ? 1 : 0) +
    (props.showRowNumber ? 1 : 0) +
    (props.showActions ? 1 : 0),
);

// Selection & numbering
function isRowSelected(rowItem) {
  return props.selectedKeys.includes(rowItem?.[props.rowKey]);
}

function rowNumber(rowIndex) {
  return (props.currentPage - 1) * props.perPage + rowIndex + 1;
}

// Cell value
function resolveDataPath(columnItem) {
  if (typeof columnItem.data === "string" && columnItem.data.trim() !== "") {
    return columnItem.data;
  }
  return columnItem.key || columnItem.label;
}

function getCellValue(rowItem, columnItem) {
  const dataPath = resolveDataPath(columnItem);
  if (!dataPath || typeof dataPath !== "string") return undefined;
  if (!dataPath.includes(".")) return rowItem?.[dataPath];
  return dataPath
    .split(".")
    .reduce(
      (accumulator, keySegment) =>
        accumulator == null ? accumulator : accumulator[keySegment],
      rowItem,
    );
}

// Formatters
function formatDateTime(rawValue) {
  const dateObj = new Date(rawValue);
  if (isNaN(dateObj.getTime())) return rawValue;
  const hours = String(dateObj.getHours()).padStart(2, "0");
  const minutes = String(dateObj.getMinutes()).padStart(2, "0");
  const seconds = String(dateObj.getSeconds()).padStart(2, "0");
  const day = String(dateObj.getDate()).padStart(2, "0");
  const month = String(dateObj.getMonth() + 1).padStart(2, "0");
  const year = dateObj.getFullYear();
  return `${hours}:${minutes}:${seconds} ${day}-${month}-${year}`;
}

function formatCell(cellValue, columnItem = null) {
  if (cellValue === null || cellValue === undefined || cellValue === "") {
    return "";
  }
  if (columnItem?.type === "datetime" && cellValue) {
    return formatDateTime(cellValue);
  }
  if (typeof cellValue === "boolean") return cellValue ? "Yes" : "No";
  if (Array.isArray(cellValue)) {
    return cellValue.length ? cellValue.join(", ") : "";
  }
  return cellValue;
}

// Cell classes
function isTruncatedColumn(columnItem) {
  if (columnItem.type === "image") return false;
  return (
    columnItem.key === "description" ||
    columnItem.key === "deskripsi" ||
    columnItem.key === "desc"
  );
}

function cellClasses(columnItem, columnIndex) {
  const classes = [columnItem.align === "right" ? "text-right" : "text-left"];

  if (columnItem.type === "image") {
    classes.push("whitespace-nowrap", "w-24", "md:w-32", "lg:w-48");
  } else if (columnIndex === 0) {
    classes.push("font-medium", "text-ink", "whitespace-nowrap");
  } else {
    classes.push("text-ink-secondary");
  }

  if (columnItem.cellClass) {
    classes.push(columnItem.cellClass);
  }

  if (isTruncatedColumn(columnItem)) {
    classes.push(
      "min-w-[160px]",
      "max-w-xs",
      "md:max-w-md",
      "lg:max-w-lg",
      "truncate",
    );
  } else if (columnItem.type !== "image") {
    classes.push("whitespace-nowrap");
  }

  return classes;
}

function cellTitle(rowItem, columnItem) {
  return isTruncatedColumn(columnItem)
    ? formatCell(getCellValue(rowItem, columnItem), columnItem)
    : undefined;
}

// Image handling
const imagePlaceholderSrc =
  "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%239ca3af' stroke-width='1.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='3' width='18' height='18' rx='2'/%3E%3Ccircle cx='8.5' cy='8.5' r='1.5'/%3E%3Cpath d='M21 15l-5-5L5 21'/%3E%3C/svg%3E";

function resolveImageSrc(rawValue, columnItem) {
  if (!rawValue || typeof rawValue !== "string") return null;
  if (/^(https?:)?\/\//.test(rawValue) || rawValue.startsWith("data:")) {
    return rawValue;
  }
  const basePrefix = columnItem.baseUrl ?? props.imageBaseUrl ?? "";
  if (!basePrefix) return rawValue;
  const normalizedBase = basePrefix.endsWith("/")
    ? basePrefix.slice(0, -1)
    : basePrefix;
  const normalizedPath = rawValue.startsWith("/") ? rawValue : `/${rawValue}`;
  return `${normalizedBase}${normalizedPath}`;
}

function handleImageError(imageErrorEvent, columnItem, rowItem) {
  const imageElement = imageErrorEvent.target;
  if (imageElement.src !== imagePlaceholderSrc) {
    const failedSrc = imageElement.src;
    imageElement.src = imagePlaceholderSrc;
    imageElement.classList.add("p-2", "opacity-60");
    emit("log", {
      level: "warn",
      source: "Image",
      action: "loadError",
      message: "Gambar gagal dimuat dan diganti ke placeholder.",
      details: {
        columnKey: columnItem.key,
        rowId: rowItem?.[props.rowKey],
        src: failedSrc,
      },
    });
  }
}
</script>
