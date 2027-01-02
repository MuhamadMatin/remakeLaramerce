<template>
  <!-- Wrapper -->
  <div
    class="w-full min-w-0 max-w-full overflow-hidden rounded-xl border border-strong bg-surface shadow-xs"
  >
    <!-- Header -->
    <TableHeader
      :form="form"
      :columns="columns"
      :selected-keys="selectedRowKeys"
      :active-panel="activePanel"
      :selected-group-by="selectedGroupBy"
      :show-group-by="showGroupBy"
      :group-by-options="groupByOptions"
      :show-deleted-filter="showDeletedFilter"
      :show-date-filter="showDateFilter"
      :date-filter-label="dateFilterLabel"
      :route-name="routeName"
      :remember-columns="rememberColumns"
      :deletable="deletable"
      :is-admin="isAdminUser"
      :hard-deletable="hardDeletable"
      :bulk-hard-delete-route="bulkHardDeleteRoute"
      :bulk-reset-password-route="bulkResetPasswordRoute"
      @toggle-panel="togglePanel"
      @close-panel="closePanel"
      @search="handleSearch"
      @group-by-change="handleGroupByChange"
      @apply-filters="applyFilters"
      @reset-filters="resetFilters"
      @update:visible-keys="handleVisibleKeysUpdate"
      @bulk-delete="bulkDelete"
      @bulk-hard-delete="bulkHardDelete"
      @bulk-reset-password="bulkResetPassword"
      @log="handleChildLog"
    >
      <template v-if="$slots['toolbar-left']" #toolbar-left>
        <slot name="toolbar-left" />
      </template>
      <template v-if="$slots.toolbar" #toolbar>
        <slot name="toolbar" />
      </template>
      <template v-if="$slots.filters" #filters="slotProps">
        <slot name="filters" v-bind="slotProps" />
      </template>
      <template v-if="$slots['bulk-actions']" #bulk-actions="slotProps">
        <slot name="bulk-actions" v-bind="slotProps" />
      </template>
    </TableHeader>

    <!-- Selection bar -->
    <SelectionBar
      :selected-count="selectedRowKeys.length"
      :total-rows="totalRows"
      @select-all="selectAllRows"
      @clear-selection="clearSelection"
    />

    <!-- Table -->
    <div class="relative border-t border-strong">
      <div class="w-full min-w-0 overflow-x-auto">
        <table class="min-w-full text-left text-xs md:text-sm">
          <TableHead
            :columns="visibleColumns"
            :checkable="checkable"
            :show-row-number="showRowNumber"
            :show-actions="showActions"
            :all-selected="allSelected"
            :some-selected="someSelected"
            :sort-key="sortKey"
            :sort-dir="sortDir"
            @toggle-all="toggleAll"
            @sort="handleSort"
          />

          <TableBody
            :columns="visibleColumns"
            :rows="effectiveRows"
            :row-key="rowKey"
            :selected-keys="selectedRowKeys"
            :is-table-loading="isTableLoading"
            :checkable="checkable"
            :show-row-number="showRowNumber"
            :show-actions="showActions"
            :current-page="currentPage"
            :per-page="perPage"
            :image-base-url="imageBaseUrl"
            :empty-text="emptyText"
            :open-action-row-id="openActionRowId"
            :is-admin="isAdminUser"
            :hard-deletable="hardDeletable"
            :edit-route="editRoute"
            :delete-route="deleteRoute"
            :hard-delete-route="hardDeleteRoute"
            :reset-password-route="resetPasswordRoute"
            @toggle-row="toggleRow"
            @toggle-action-menu="toggleActionMenu"
            @close-action-menu="closeActionMenu"
            @delete-row="destroyRow"
            @hard-delete-row="hardDestroyRow"
            @reset-password-row="resetPasswordRow"
            @log="handleChildLog"
          >
            <template v-if="$slots.empty" #empty>
              <slot name="empty" />
            </template>

            <template
              v-for="columnItem in slottedCellColumns"
              :key="`slot-cell-${columnItem.key}`"
              #[`cell-${columnItem.key}`]="slotProps"
            >
              <slot :name="`cell-${columnItem.key}`" v-bind="slotProps" />
            </template>

            <template v-if="$slots['row-actions']" #row-actions="slotProps">
              <slot name="row-actions" v-bind="slotProps" />
            </template>
            <template
              v-if="$slots['row-actions-mobile']"
              #row-actions-mobile="slotProps"
            >
              <slot name="row-actions-mobile" v-bind="slotProps" />
            </template>

            <template v-if="$slots['row-subrow']" #row-subrow="slotProps">
              <slot name="row-subrow" v-bind="slotProps" />
            </template>
          </TableBody>
        </table>
      </div>
    </div>

    <!-- Footer -->
    <TableFooter
      :from="from"
      :to="to"
      :total-rows="totalRows"
      :per-page="perPage"
      :per-page-options="perPageOptions"
      :current-page="currentPage"
      :last-page="lastPage"
      @per-page-change="changePerPage"
      @page-change="goToPage"
    />
  </div>
</template>

<script setup>
import {
  ref,
  reactive,
  computed,
  watch,
  useSlots,
  onMounted,
  onUnmounted,
} from "vue";
import { router, usePage } from "@inertiajs/vue3";
import Swal from "sweetalert2";
import TableHeader from "./datatables/header.vue";
import SelectionBar from "./datatables/selection-bar.vue";
import TableHead from "./datatables/table-head.vue";
import TableBody from "./datatables/table-body.vue";
import TableFooter from "./datatables/footer.vue";

// Props
const props = defineProps({
  columns: { type: Array, required: true },
  rows: { type: Array, default: () => [] },
  data: { type: Array, default: null },
  meta: { type: Object, default: () => ({}) },
  filters: { type: Object, default: () => ({}) },
  routeName: { type: String, default: "" },
  rowKey: { type: String, default: "id" },
  checkable: { type: Boolean, default: true },
  deletable: { type: Boolean, default: true },
  hardDeletable: { type: Boolean, default: true },
  isAdmin: { type: Boolean, default: null },
  bulkDeleteRoute: { type: String, default: "" },
  bulkHardDeleteRoute: { type: String, default: "" },
  resetPasswordRoute: { type: [String, Function], default: null },
  bulkResetPasswordRoute: { type: String, default: "" },
  showDeletedFilter: { type: Boolean, default: false },
  showDateFilter: { type: Boolean, default: true },
  dateFilterLabel: { type: String, default: "Date" },
  perPageOptions: { type: Array, default: () => [10, 25, 50, 100] },
  rememberColumns: { type: Boolean, default: true },
  showActions: { type: Boolean, default: true },
  showGroupBy: { type: Boolean, default: true },
  groupByOptions: { type: Array, default: () => [] },
  showRowNumber: { type: Boolean, default: false },
  editRoute: { type: [String, Function], default: null },
  deleteRoute: { type: [String, Function], default: null },
  hardDeleteRoute: { type: [String, Function], default: null },
  imageBaseUrl: { type: String, default: "" },
  emptyText: {
    type: String,
    default: "Tidak ada data yang cocok dengan filter / pencarian.",
  },
  loading: { type: Boolean, default: false },
  debugLog: { type: Boolean, default: true },
});

// Emits
const emit = defineEmits({
  "selection-change": null,
  "bulk-delete": null,
  "bulk-hard-delete": null,
  "bulk-reset-password": null,
  "hard-delete": null,
  "group-by-change": null,
  error: null,
});

// Context
const page = usePage();
const slots = useSlots();

// Admin detection
const isAdminUser = computed(() => {
  if (typeof props.isAdmin === "boolean") return props.isAdmin;
  const authUser = page.props.auth?.user;
  if (!authUser) return false;
  if (authUser.is_admin === true || authUser.role === "admin") return true;
  if (Array.isArray(authUser.roles) && authUser.roles.includes("admin")) {
    return true;
  }
  const userPermissions = Array.isArray(authUser.permissions)
    ? authUser.permissions
    : Array.isArray(page.props.auth?.permissions)
      ? page.props.auth.permissions
      : [];
  if (
    userPermissions.some(
      (slug) => slug === "hard_delete" || slug.endsWith(".hard_delete"),
    )
  ) {
    return true;
  }
  return false;
});

// Logger
function logDatatableEvent(level, source, action, message, details = {}) {
  const logPayload = {
    source,
    action,
    message,
    routeName: props.routeName,
    details,
    timestamp: new Date().toISOString(),
  };

  if (props.debugLog) {
    const logPrefix = `[DataTable:${source}] ${action}: ${message}`;
    if (level === "error") {
      console.error(logPrefix, logPayload);
    } else {
      console.warn(logPrefix, logPayload);
    }
  }

  if (level === "error") {
    emit("error", logPayload);
  }
}

function handleChildLog(logEntry) {
  if (!logEntry) return;
  logDatatableEvent(
    logEntry.level || "warn",
    logEntry.source || "Child",
    logEntry.action || "unknown",
    logEntry.message || "Terjadi peringatan pada komponen DataTable.",
    logEntry.details || {},
  );
}

function showToast(icon, title, text) {
  Swal.fire({
    toast: true,
    position: "top-end",
    icon,
    title,
    text,
    timer: 2000,
    showConfirmButton: false,
  });
}

// Filters state
const reservedFilterKeys = ["page", "per_page", "sort", "direction"];

const normalizedInitialFilters =
  props.filters &&
  !Array.isArray(props.filters) &&
  typeof props.filters === "object"
    ? props.filters
    : {};

const form = reactive({
  search:
    typeof normalizedInitialFilters.search === "string"
      ? normalizedInitialFilters.search
      : "",
  date_from:
    typeof normalizedInitialFilters.date_from === "string"
      ? normalizedInitialFilters.date_from
      : "",
  date_to:
    typeof normalizedInitialFilters.date_to === "string"
      ? normalizedInitialFilters.date_to
      : "",
  deleted_records:
    typeof normalizedInitialFilters.deleted_records === "string"
      ? normalizedInitialFilters.deleted_records
      : "",
  ...Object.fromEntries(
    Object.entries(normalizedInitialFilters)
      .filter(
        ([filterKey, filterValue]) =>
          !reservedFilterKeys.includes(filterKey) &&
          typeof filterValue !== "function",
      )
      .map(([filterKey, filterValue]) => [filterKey, filterValue ?? ""]),
  ),
});

// UI state
const activePanel = ref(null);
const selectedRowKeys = ref([]);
const isLoading = ref(false);
const openActionRowId = ref(null);
const visibleKeys = ref(
  props.columns
    .filter((columnItem) => columnItem.visible !== false)
    .map((columnItem) => columnItem.key),
);
const selectedGroupBy = ref(
  typeof normalizedInitialFilters.group_by === "string"
    ? normalizedInitialFilters.group_by
    : "",
);

const isTableLoading = computed(() =>
  Boolean(props.loading || isLoading.value),
);

// Effective rows
const effectiveRows = computed(() => {
  if (Array.isArray(props.rows) && props.rows.length > 0) return props.rows;
  if (Array.isArray(props.data)) return props.data;
  return Array.isArray(props.rows) ? props.rows : [];
});

// Columns
const visibleColumns = computed(() =>
  props.columns.filter((columnItem) =>
    visibleKeys.value.includes(columnItem.key),
  ),
);

const slottedCellColumns = computed(() =>
  visibleColumns.value.filter((columnItem) =>
    Boolean(slots[`cell-${columnItem.key}`]),
  ),
);

function handleVisibleKeysUpdate(nextVisibleKeys) {
  visibleKeys.value = Array.isArray(nextVisibleKeys) ? nextVisibleKeys : [];
}

// Panels
function togglePanel(panelName) {
  activePanel.value = activePanel.value === panelName ? null : panelName;
}

function closePanel(panelName) {
  if (activePanel.value === panelName) {
    activePanel.value = null;
  }
}

function toggleActionMenu(rowId) {
  openActionRowId.value = openActionRowId.value === rowId ? null : rowId;
}

function closeActionMenu(rowId) {
  if (openActionRowId.value === rowId) {
    openActionRowId.value = null;
  }
}

// Safe filters
const safeFilters = computed(() => {
  if (
    !props.filters ||
    Array.isArray(props.filters) ||
    typeof props.filters !== "object"
  ) {
    return {};
  }
  return props.filters;
});

watch(
  safeFilters,
  (newFilters) => {
    if (
      typeof newFilters.search === "string" &&
      newFilters.search !== form.search
    ) {
      form.search = newFilters.search;
    }
    if (
      typeof newFilters.date_from === "string" &&
      newFilters.date_from !== form.date_from
    ) {
      form.date_from = newFilters.date_from;
    }
    if (
      typeof newFilters.date_to === "string" &&
      newFilters.date_to !== form.date_to
    ) {
      form.date_to = newFilters.date_to;
    }
    if (
      typeof newFilters.deleted_records === "string" &&
      newFilters.deleted_records !== form.deleted_records
    ) {
      form.deleted_records = newFilters.deleted_records;
    }
    if (typeof newFilters.group_by === "string") {
      selectedGroupBy.value = newFilters.group_by;
    }
  },
  { deep: true },
);

// Pagination meta
const paginationMeta = computed(
  () => (props.meta?.meta ? props.meta.meta : props.meta) || {},
);
const currentPage = computed(() =>
  Number(paginationMeta.value.current_page ?? 1),
);
const perPage = computed(() => Number(paginationMeta.value.per_page ?? 10));
const totalRows = computed(() =>
  Number(paginationMeta.value.total ?? effectiveRows.value.length),
);
const lastPage = computed(() =>
  Number(
    paginationMeta.value.last_page ??
      Math.max(1, Math.ceil(totalRows.value / perPage.value)),
  ),
);
const from = computed(() =>
  Number(
    paginationMeta.value.from ??
      (totalRows.value > 0 ? (currentPage.value - 1) * perPage.value + 1 : 0),
  ),
);
const to = computed(() =>
  Number(
    paginationMeta.value.to ??
      Math.min(currentPage.value * perPage.value, totalRows.value),
  ),
);

// Sorting
const sortKey = computed(() => {
  const currentSort = safeFilters.value?.sort;
  if (typeof currentSort === "string" && currentSort.trim() !== "") {
    return currentSort.trim();
  }
  return null;
});

const sortDir = computed(() => {
  const currentDirection = safeFilters.value?.direction;
  if (typeof currentDirection === "string") {
    const normalizedDirection = currentDirection.toLowerCase().trim();
    if (normalizedDirection === "desc" || normalizedDirection === "asc") {
      return normalizedDirection;
    }
  }
  return "asc";
});

// Query
function updateQuery(overrides = {}, { replace = false } = {}) {
  if (!props.routeName) {
    logDatatableEvent(
      "warn",
      "Query",
      "updateQuery",
      "Prop routeName kosong sehingga permintaan Inertia dibatalkan.",
      { overrides },
    );
    return;
  }

  const queryPayload = {
    ...form,
    page: 1,
    per_page: perPage.value,
    ...(sortKey.value ? { sort: sortKey.value, direction: sortDir.value } : {}),
    ...(selectedGroupBy.value ? { group_by: selectedGroupBy.value } : {}),
    ...overrides,
  };

  const filteredParams = Object.fromEntries(
    Object.entries(queryPayload).filter(
      ([, paramValue]) =>
        paramValue !== "" &&
        paramValue !== null &&
        paramValue !== undefined &&
        typeof paramValue !== "function",
    ),
  );

  router.get(props.routeName, filteredParams, {
    preserveState: true,
    preserveScroll: true,
    replace,
    onError: (errors) => {
      logDatatableEvent(
        "error",
        "Query",
        "router.get",
        "Gagal memuat data tabel dari server.",
        { params: filteredParams, errors },
      );
      showToast("error", "Gagal Memuat", "Terjadi kesalahan saat memuat data.");
    },
  });
}

// Toolbar handlers
function handleSearch(searchValue) {
  form.search = searchValue;
  updateQuery({ page: 1 }, { replace: true });
}

function handleGroupByChange(groupByValue) {
  selectedGroupBy.value = groupByValue;
  emit("group-by-change", groupByValue);
  updateQuery({ page: 1, group_by: groupByValue || undefined });
}

function applyFilters() {
  updateQuery({ page: 1 });
}

function resetFilters() {
  for (const filterKey of Object.keys(form)) {
    form[filterKey] = "";
  }
  selectedGroupBy.value = "";
  updateQuery({ page: 1, sort: null, direction: null, group_by: undefined });
}

function handleSort(sortPayload) {
  updateQuery({
    page: 1,
    sort: sortPayload.key,
    direction: sortPayload.direction,
  });
}

function goToPage(targetPageNumber) {
  updateQuery({ page: targetPageNumber });
}

function changePerPage(nextPerPage) {
  updateQuery({ page: 1, per_page: nextPerPage });
}

// Selection
const rowIds = computed(() =>
  effectiveRows.value.map((rowItem) => rowItem[props.rowKey]),
);

const allSelected = computed(
  () =>
    rowIds.value.length > 0 &&
    rowIds.value.every((rowIdentifier) =>
      selectedRowKeys.value.includes(rowIdentifier),
    ),
);

const someSelected = computed(() =>
  rowIds.value.some((rowIdentifier) =>
    selectedRowKeys.value.includes(rowIdentifier),
  ),
);

function toggleAll(isChecked) {
  if (isChecked) {
    selectedRowKeys.value = [
      ...new Set([...selectedRowKeys.value, ...rowIds.value]),
    ];
  } else {
    selectedRowKeys.value = selectedRowKeys.value.filter(
      (rowIdentifier) => !rowIds.value.includes(rowIdentifier),
    );
  }
}

function toggleRow(rowIdentifier) {
  if (selectedRowKeys.value.includes(rowIdentifier)) {
    selectedRowKeys.value = selectedRowKeys.value.filter(
      (selectedKey) => selectedKey !== rowIdentifier,
    );
  } else {
    selectedRowKeys.value = [...selectedRowKeys.value, rowIdentifier];
  }
}

function selectAllRows() {
  selectedRowKeys.value = [
    ...new Set([...selectedRowKeys.value, ...rowIds.value]),
  ];
}

function clearSelection() {
  selectedRowKeys.value = [];
}

watch(
  selectedRowKeys,
  (selectedArray) => emit("selection-change", selectedArray),
  { deep: true },
);

// Action runner
function confirmAction({
  actionName,
  title,
  text,
  confirmButtonClass,
  confirmButtonText,
  method,
  targetRoute,
  requestData,
  fallbackEmit,
  fallbackPayload,
  missingRouteMessage,
  missingRouteToast,
  successMessage,
  errorMessage,
  onSuccessComplete,
}) {
  Swal.fire({
    title,
    text,
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    buttonsStyling: false,
    customClass: {
      confirmButton: `rounded-lg px-4 py-2 text-sm font-medium transition cursor-pointer ${confirmButtonClass}`,
      cancelButton:
        "rounded-lg border border-strong bg-elevated px-4 py-2 text-sm font-medium text-ink-label transition hover:bg-hover cursor-pointer",
    },
    confirmButtonText,
    cancelButtonText: "Batal",
  }).then((confirmResult) => {
    if (!confirmResult.isConfirmed) return;

    if (!targetRoute) {
      logDatatableEvent(
        "warn",
        "Action",
        actionName,
        missingRouteMessage,
        fallbackPayload,
      );
      if (fallbackEmit) emit(fallbackEmit, fallbackPayload);
      if (missingRouteToast) {
        showToast("info", "Endpoint Belum Tersedia", missingRouteToast);
      }
      return;
    }

    const requestOptions = {
      preserveScroll: true,
      onSuccess: () => {
        if (onSuccessComplete) onSuccessComplete();
        showToast("success", "Berhasil!", successMessage);
      },
      onError: (errors) => {
        logDatatableEvent("error", "Action", actionName, errorMessage, {
          route: targetRoute,
          payload: requestData,
          errors,
        });
        showToast("error", "Gagal!", errorMessage);
      },
    };

    if (method === "put") {
      router.put(targetRoute, requestData, requestOptions);
    } else {
      router.delete(targetRoute, { ...requestOptions, data: requestData });
    }
  });
}

// Row actions
function destroyRow(actionPayload) {
  const rowItem = actionPayload?.row;
  const targetRoute = actionPayload?.url;
  const rowId = rowItem?.[props.rowKey];

  if (!targetRoute) {
    logDatatableEvent(
      "warn",
      "Action",
      "delete",
      "Prop deleteRoute belum dikonfigurasi.",
      { rowId },
    );
    return;
  }

  confirmAction({
    actionName: "delete",
    title: "Konfirmasi Hapus",
    text: "Hapus data ini? Aksi ini tidak bisa dibatalkan.",
    confirmButtonClass:
      "bg-danger-solid text-danger-ink hover:bg-danger-solid-hover",
    confirmButtonText: "Ya, hapus",
    method: "delete",
    targetRoute,
    requestData: { id: rowId, slug: rowItem?.slug },
    successMessage: "Data berhasil dihapus.",
    errorMessage: "Data gagal dihapus.",
    onSuccessComplete: () => {
      selectedRowKeys.value = selectedRowKeys.value.filter(
        (rowIdentifier) => rowIdentifier !== rowId,
      );
    },
  });
}

function hardDestroyRow(actionPayload) {
  const rowItem = actionPayload?.row;
  const targetRoute = actionPayload?.url;
  const rowId = rowItem?.[props.rowKey];

  if (!isAdminUser.value) {
    logDatatableEvent(
      "warn",
      "Action",
      "hardDelete",
      "Akses ditolak: Hard Delete hanya diizinkan untuk akun admin.",
      { rowId },
    );
    return;
  }

  confirmAction({
    actionName: "hardDelete",
    title: "Hapus Permanen",
    text: "Data ini akan dihapus permanen dari database dan tidak dapat dipulihkan. Lanjutkan?",
    confirmButtonClass:
      "bg-hard-danger-solid text-danger-ink hover:bg-hard-danger-solid-hover",
    confirmButtonText: "Ya, hapus permanen",
    method: "delete",
    targetRoute,
    requestData: { id: rowId, slug: rowItem?.slug },
    fallbackEmit: "hard-delete",
    fallbackPayload: { id: rowId, row: rowItem },
    missingRouteMessage:
      "Prop hardDeleteRoute belum dikonfigurasi; event hard-delete dipancarkan.",
    missingRouteToast: "Event hard-delete dicatat di console log.",
    successMessage: "Data berhasil dihapus permanen.",
    errorMessage: "Data gagal dihapus permanen.",
    onSuccessComplete: () => {
      selectedRowKeys.value = selectedRowKeys.value.filter(
        (rowIdentifier) => rowIdentifier !== rowId,
      );
    },
  });
}

function resetPasswordRow(actionPayload) {
  const rowItem = actionPayload?.row;
  const targetRoute = actionPayload?.url;
  const rowId = rowItem?.[props.rowKey];

  if (!targetRoute) {
    logDatatableEvent(
      "warn",
      "Action",
      "resetPassword",
      "Prop resetPasswordRoute belum dikonfigurasi.",
      { rowId },
    );
    return;
  }

  confirmAction({
    actionName: "resetPassword",
    title: "Reset Password",
    text: "Reset password user ini? Password akan dikembalikan ke default.",
    confirmButtonClass:
      "bg-warning-solid text-warning-ink hover:opacity-90",
    confirmButtonText: "Ya, reset",
    method: "put",
    targetRoute,
    requestData: { id: rowId },
    successMessage: "Password berhasil direset.",
    errorMessage: "Password gagal direset.",
  });
}

// Bulk actions
function bulkDelete() {
  if (!selectedRowKeys.value.length) return;
  const selectedIds = [...selectedRowKeys.value];

  confirmAction({
    actionName: "bulkDelete",
    title: "Konfirmasi Hapus",
    text: `Hapus ${selectedIds.length} data terpilih? Aksi ini tidak bisa dibatalkan.`,
    confirmButtonClass:
      "bg-danger-solid text-danger-ink hover:bg-danger-solid-hover",
    confirmButtonText: "Ya, hapus",
    method: "delete",
    targetRoute: props.bulkDeleteRoute,
    requestData: { ids: selectedIds },
    fallbackEmit: "bulk-delete",
    fallbackPayload: selectedIds,
    missingRouteMessage:
      "Prop bulkDeleteRoute belum dikonfigurasi; event bulk-delete dipancarkan.",
    successMessage: "Data terpilih berhasil dihapus.",
    errorMessage: "Data terpilih gagal dihapus.",
    onSuccessComplete: () => {
      selectedRowKeys.value = [];
    },
  });
}

function bulkHardDelete() {
  if (!selectedRowKeys.value.length) return;
  const selectedIds = [...selectedRowKeys.value];

  if (!isAdminUser.value) {
    logDatatableEvent(
      "warn",
      "Action",
      "bulkHardDelete",
      "Akses ditolak: Bulk Hard Delete hanya diizinkan untuk akun admin.",
      { count: selectedIds.length },
    );
    return;
  }

  confirmAction({
    actionName: "bulkHardDelete",
    title: "Hapus Permanen Massal",
    text: `${selectedIds.length} data terpilih akan dihapus permanen dari database dan tidak dapat dipulihkan. Lanjutkan?`,
    confirmButtonClass:
      "bg-hard-danger-solid text-danger-ink hover:bg-hard-danger-solid-hover",
    confirmButtonText: "Ya, hapus permanen",
    method: "delete",
    targetRoute: props.bulkHardDeleteRoute,
    requestData: { ids: selectedIds },
    fallbackEmit: "bulk-hard-delete",
    fallbackPayload: selectedIds,
    missingRouteMessage:
      "Prop bulkHardDeleteRoute belum dikonfigurasi; event bulk-hard-delete dipancarkan.",
    missingRouteToast: "Event bulk-hard-delete dicatat di console log.",
    successMessage: "Data terpilih berhasil dihapus permanen.",
    errorMessage: "Data terpilih gagal dihapus permanen.",
    onSuccessComplete: () => {
      selectedRowKeys.value = [];
    },
  });
}

function bulkResetPassword() {
  if (!selectedRowKeys.value.length) return;
  const selectedIds = [...selectedRowKeys.value];

  confirmAction({
    actionName: "bulkResetPassword",
    title: "Reset Password",
    text: `Reset password ${selectedIds.length} user terpilih? Password akan dikembalikan ke default.`,
    confirmButtonClass:
      "bg-warning-solid text-warning-ink hover:opacity-90",
    confirmButtonText: "Ya, reset",
    method: "put",
    targetRoute: props.bulkResetPasswordRoute,
    requestData: { ids: selectedIds },
    fallbackEmit: "bulk-reset-password",
    fallbackPayload: selectedIds,
    missingRouteMessage:
      "Prop bulkResetPasswordRoute belum dikonfigurasi; event bulk-reset-password dipancarkan.",
    successMessage: "Password user terpilih berhasil direset.",
    errorMessage: "Password user terpilih gagal direset.",
    onSuccessComplete: () => {
      selectedRowKeys.value = [];
    },
  });
}

// Keyboard & Inertia lifecycle
function handleKeydown(keyboardEvent) {
  if (keyboardEvent.key === "Escape") {
    if (activePanel.value) activePanel.value = null;
    if (openActionRowId.value !== null) openActionRowId.value = null;
  }
}

const offStart = router.on("start", () => {
  isLoading.value = true;
  openActionRowId.value = null;
});

const offFinish = router.on("finish", () => {
  isLoading.value = false;
});

const offException = router.on("exception", (exceptionEvent) => {
  logDatatableEvent(
    "error",
    "Inertia",
    "exception",
    "Terjadi exception saat komunikasi Inertia.",
    { exception: exceptionEvent?.detail?.exception?.message ?? exceptionEvent },
  );
});

onMounted(() => {
  document.addEventListener("keydown", handleKeydown);
});

onUnmounted(() => {
  document.removeEventListener("keydown", handleKeydown);
  offStart();
  offFinish();
  offException();
});
</script>
