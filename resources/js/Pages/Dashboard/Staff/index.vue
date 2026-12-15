<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-slate-50 text-gray-900 flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 md:p-6 lg:p-8 flex flex-col gap-6">
        <!-- Header -->
        <div
          class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
          <div class="flex flex-col gap-1">
            <h1
              class="text-2xl font-bold text-gray-950 tracking-tight md:text-3xl"
            >
              Staff
            </h1>
            <p class="text-xs text-gray-500 md:text-sm">
              Kelola penugasan staff aktif pada toko.
            </p>
          </div>
          <Button
            v-if="can('staff.create')"
            href="/dashboard/staff/add"
            variant="second"
            size="md"
            icon="lucide:plus"
            class="w-full md:w-auto"
          >
            New Staff
          </Button>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="staffs.data"
          :meta="staffs"
          :filters="filters"
          row-key="id_staff"
          route-name="/dashboard/staff"
          :edit-route="can('staff.update') ? '/dashboard/staff/edit/:id_staff' : null"
          :delete-route="can('staff.delete') ? '/dashboard/staff/delete/:id_staff' : null"
          :bulk-delete-route="can('staff.delete') ? '/dashboard/staff/bulk-destroy' : ''"
          :deletable="can('staff.delete')"
          :checkable="canAny(['staff.delete', 'staff.hard_delete'])"
          :hard-deletable="can('staff.hard_delete')"
          :hard-delete-route="can('staff.hard_delete') ? '/dashboard/staff/hard-delete/:id_staff' : null"
          :bulk-hard-delete-route="can('staff.hard_delete') ? '/dashboard/staff/bulk-hard-delete' : ''"
          :show-actions="canAny(['staff.update', 'staff.delete', 'staff.hard_delete'])"
          :show-deleted-filter="can('records.view_deleted')"
          :show-group-by="false"
          date-filter-label="Created at"
        >
          <!-- Filters -->
          <template #filters="{ form }">
            <!-- Store filter -->
            <div v-if="stores.length > 0" class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
              >
                Store
              </label>
              <div class="relative">
                <select
                  v-model="form.store_id"
                  class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 pr-8 text-xs text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 md:text-sm"
                >
                  <option value="">All stores</option>
                  <option
                    v-for="storeItem in stores"
                    :key="storeItem.id_store"
                    :value="storeItem.id_store"
                  >
                    {{ storeItem.name }}
                  </option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400"
                />
              </div>
            </div>

            <!-- Status filter -->
            <div class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
              >
                Status
              </label>
              <div class="relative">
                <select
                  v-model="form.is_active"
                  class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 pr-8 text-xs text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 md:text-sm"
                >
                  <option value="">All status</option>
                  <option value="1">Active</option>
                  <option value="0">Inactive</option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400"
                />
              </div>
            </div>
          </template>

          <!-- Status badge cell -->
          <template #cell-is_active="{ value }">
            <Badge
              :label="value ? 'Active' : 'Inactive'"
              :variant="value ? 'emerald' : 'rose'"
            />
          </template>
        </DataTable>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { computed } from "vue";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import DataTable from "../../Components/datatables.vue";
import Button from "../../Components/button.vue";
import Badge from "../../Components/badge.vue";
import { usePermission } from "../../../usePermission.js";

// Props
const props = defineProps({
  staffs: {
    type: Object,
    required: true,
  },
  stores: {
    type: Array,
    default: () => [],
  },
  is_admin: {
    type: Boolean,
    default: false,
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
});

// Permissions
const { can, canAny } = usePermission();

// Columns
const columns = computed(() => {
  const baseColumns = [
    { key: "user", label: "Name", data: "user.name" },
    { key: "username", label: "Username", data: "user.username" },
    { key: "email", label: "Email", data: "user.email" },
    { key: "store", label: "Store", data: "store.name" },
    { key: "is_active", label: "Status", data: "is_active" },
  ];

  if (
    can("records.view_deleted") &&
    (props.filters?.deleted_records === "with" ||
      props.filters?.deleted_records === "only")
  ) {
    baseColumns.push(
      {
        key: "deleted_at",
        label: "Deleted At",
        data: "deleted_at",
        type: "datetime",
      },
      {
        key: "deleted_by",
        label: "Deleted By",
        data: "deleted_by",
      },
    );
  }

  return baseColumns;
});
</script>
