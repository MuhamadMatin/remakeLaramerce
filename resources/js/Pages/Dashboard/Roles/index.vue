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
              Roles
            </h1>
            <p class="text-xs text-gray-500 md:text-sm">
              Kelola role pengguna dan matriks permission aplikasi.
            </p>
          </div>
          <div class="flex flex-col gap-2 md:flex-row md:items-center">
            <Button
              v-if="can('permissions.view')"
              href="/dashboard/permissions"
              variant="third"
              size="md"
              icon="lucide:key-round"
              class="w-full md:w-auto"
            >
              Permissions
            </Button>
            <Button
              v-if="can('roles.create')"
              href="/dashboard/roles/add"
              variant="second"
              size="md"
              icon="lucide:plus"
              class="w-full md:w-auto"
            >
              New Role
            </Button>
          </div>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="roles.data"
          :meta="roles"
          :filters="filters"
          row-key="slug"
          route-name="/dashboard/roles"
          :edit-route="can('roles.update') ? '/dashboard/roles/edit/:slug' : null"
          :delete-route="can('roles.delete') ? '/dashboard/roles/delete/:slug' : null"
          :deletable="can('roles.delete')"
          :hard-deletable="false"
          :checkable="false"
          :show-group-by="false"
          date-filter-label="Created at"
        >
          <!-- Type cell -->
          <template #cell-is_system="{ value }">
            <Badge
              :label="value ? 'System' : 'Custom'"
              :variant="value ? 'default' : 'emerald'"
            />
          </template>
        </DataTable>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup lang="ts">
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import DataTable from "../../Components/datatables.vue";
import Button from "../../Components/button.vue";
import Badge from "../../Components/badge.vue";
import { usePermission } from "../../../usePermission.js";

// Props
defineProps({
  roles: {
    type: Object,
    required: true,
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
});

// Permissions
const { can } = usePermission();

// Columns
const columns = [
  { key: "name", label: "Name", data: "name" },
  { key: "slug", label: "Slug", data: "slug" },
  { key: "description", label: "Description", data: "description" },
  { key: "users_count", label: "Users", data: "users_count" },
  { key: "permissions_count", label: "Permissions", data: "permissions_count" },
  { key: "is_system", label: "Type", data: "is_system" },
];
</script>
