<template>
  <!-- Toolbar -->
  <div
    class="flex flex-col gap-3 p-3.5 md:flex-row md:items-center md:justify-between md:p-4 lg:p-5"
  >
    <!-- Left -->
    <div class="flex flex-wrap items-center justify-end gap-2 md:justify-start">
      <BulkActions
        :selected-keys="selectedKeys"
        :is-open="activePanel === 'bulkActions'"
        :deletable="deletable"
        :is-admin="isAdmin"
        :hard-deletable="hardDeletable"
        :bulk-hard-delete-route="bulkHardDeleteRoute"
        :bulk-reset-password-route="bulkResetPasswordRoute"
        @toggle="emit('toggle-panel', 'bulkActions')"
        @close="emit('close-panel', 'bulkActions')"
        @bulk-delete="emit('bulk-delete')"
        @bulk-hard-delete="emit('bulk-hard-delete')"
        @bulk-reset-password="emit('bulk-reset-password')"
      >
        <template #bulk-actions="slotProps">
          <slot name="bulk-actions" v-bind="slotProps" />
        </template>
      </BulkActions>

      <GroupBy
        v-if="showGroupBy"
        :model-value="selectedGroupBy"
        :columns="columns"
        :options="groupByOptions"
        @change="emit('group-by-change', $event)"
      />

      <slot name="toolbar-left" />
    </div>

    <!-- Right -->
    <div class="flex w-full items-center gap-2 md:w-auto">
      <Search
        :model-value="form.search"
        @update:model-value="handleSearchInput"
        @search="emit('search', $event)"
      />

      <Filter
        :form="form"
        :is-open="activePanel === 'filters'"
        :show-deleted-filter="showDeletedFilter"
        :show-date-filter="showDateFilter"
        :date-filter-label="dateFilterLabel"
        @toggle="emit('toggle-panel', 'filters')"
        @close="emit('close-panel', 'filters')"
        @apply="emit('apply-filters')"
        @reset="emit('reset-filters')"
        @log="emit('log', $event)"
      >
        <template #filters="slotProps">
          <slot name="filters" v-bind="slotProps" />
        </template>
      </Filter>

      <ViewColumn
        :columns="columns"
        :route-name="routeName"
        :remember-columns="rememberColumns"
        :is-open="activePanel === 'columns'"
        @toggle="emit('toggle-panel', 'columns')"
        @close="emit('close-panel', 'columns')"
        @update:visible-keys="emit('update:visibleKeys', $event)"
        @log="emit('log', $event)"
      />

      <slot name="toolbar" />
    </div>
  </div>
</template>

<script setup>
import BulkActions from "./bulk-actions.vue";
import GroupBy from "./group-by.vue";
import Search from "./search.vue";
import Filter from "./filter.vue";
import ViewColumn from "./view-column.vue";

// Props
const props = defineProps({
  form: {
    type: Object,
    required: true,
  },
  columns: {
    type: Array,
    required: true,
  },
  selectedKeys: {
    type: Array,
    default: () => [],
  },
  activePanel: {
    type: String,
    default: null,
  },
  selectedGroupBy: {
    type: String,
    default: "",
  },
  showGroupBy: {
    type: Boolean,
    default: true,
  },
  groupByOptions: {
    type: Array,
    default: () => [],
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
  routeName: {
    type: String,
    default: "",
  },
  rememberColumns: {
    type: Boolean,
    default: true,
  },
  deletable: {
    type: Boolean,
    default: true,
  },
  isAdmin: {
    type: Boolean,
    default: false,
  },
  hardDeletable: {
    type: Boolean,
    default: true,
  },
  bulkHardDeleteRoute: {
    type: String,
    default: "",
  },
  bulkResetPasswordRoute: {
    type: String,
    default: "",
  },
});

// Emits
const emit = defineEmits({
  "toggle-panel": null,
  "close-panel": null,
  search: null,
  "group-by-change": null,
  "apply-filters": null,
  "reset-filters": null,
  "update:visibleKeys": null,
  "bulk-delete": null,
  "bulk-hard-delete": null,
  "bulk-reset-password": null,
  log: null,
});

// Search sync
function handleSearchInput(searchValue) {
  props.form.search = searchValue;
}
</script>
