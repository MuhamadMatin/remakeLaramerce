<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-slate-50 text-gray-900 flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 flex flex-col gap-6 md:p-6 lg:p-8">
        <!-- Header -->
        <div
          class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
          <div class="flex flex-col gap-1">
            <h1
              class="text-2xl font-bold text-gray-950 tracking-tight md:text-3xl"
            >
              Stores
            </h1>
            <p class="text-xs text-gray-500 md:text-sm">
              Kelola profil toko, logo, pemilik, dan jumlah staff.
            </p>
          </div>
          <Button
            v-if="can('stores.create')"
            href="/dashboard/stores/add"
            variant="second"
            size="md"
            icon="lucide:plus"
            class="self-end md:self-auto"
          >
            New Store
          </Button>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="stores.data"
          :meta="stores"
          :filters="filters"
          row-key="id_store"
          route-name="/dashboard/stores"
          image-base-url="/storage"
          :edit-route="can('stores.update') ? '/dashboard/stores/edit/:id_store' : null"
          :delete-route="can('stores.delete') ? '/dashboard/stores/delete/:id_store' : null"
          :bulk-delete-route="can('stores.delete') ? '/dashboard/stores/bulk-destroy' : ''"
          :deletable="can('stores.delete')"
          :checkable="canAny(['stores.delete', 'stores.hard_delete'])"
          :hard-deletable="is_admin && can('stores.hard_delete')"
          :hard-delete-route="is_admin && can('stores.hard_delete') ? '/dashboard/stores/hard-delete/:id_store' : null"
          :bulk-hard-delete-route="is_admin && can('stores.hard_delete') ? '/dashboard/stores/bulk-hard-delete' : ''"
          :is-admin="is_admin"
          :show-actions="canAny(['stores.update', 'stores.delete', 'stores.hard_delete'])"
          :show-deleted-filter="can('records.view_deleted')"
          :show-group-by="false"
          date-filter-label="Created at"
        >
          <!-- Owner cell -->
          <template #cell-owner="{ row }">
            <div v-if="row.owner?.user" class="flex flex-col">
              <span class="font-medium text-gray-900">
                {{ row.owner.user.name }}
              </span>
              <span class="text-xs text-gray-500">
                {{ row.owner.user.email }}
              </span>
            </div>
            <span v-else class="text-gray-400">-</span>
          </template>

          <!-- Staff count cell -->
          <template #cell-staffs_count="{ value }">
            <Badge
              :label="`${Number(value ?? 0)} staff`"
              :variant="Number(value ?? 0) > 0 ? 'emerald' : 'default'"
            />
          </template>
        </DataTable>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { computed } from "vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import DataTable from "../../Components/datatables.vue";
import Button from "../../Components/button.vue";
import Badge from "../../Components/badge.vue";
import { usePermission } from "../../../usePermission.js";

// Props
const props = defineProps({
  stores: {
    type: Object,
    required: true,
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
    { key: "logo_path", label: "Logo", data: "logo_path", type: "image" },
    { key: "name", label: "Name", data: "name" },
    { key: "email", label: "Email", data: "email" },
    { key: "phone_number", label: "Phone", data: "phone_number" },
    { key: "owner", label: "Owner", data: "owner.user.name" },
    { key: "staffs_count", label: "Staff", data: "staffs_count" },
    {
      key: "created_at",
      label: "Created At",
      data: "created_at",
      type: "datetime",
    },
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
