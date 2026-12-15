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
              Permissions
            </h1>
            <p class="text-xs text-gray-500 md:text-sm">
              Kelola daftar izin fitur aplikasi yang dapat ditetapkan ke role.
            </p>
          </div>
          <div class="flex flex-col gap-2 md:flex-row md:items-center">
            <Button
              v-if="can('roles.view')"
              href="/dashboard/roles"
              variant="third"
              size="md"
              icon="lucide:shield"
              class="w-full md:w-auto"
            >
              Roles
            </Button>
            <Button
              v-if="can('permissions.create')"
              href="/dashboard/permissions/add"
              variant="second"
              size="md"
              icon="lucide:plus"
              class="w-full md:w-auto"
            >
              New Permission
            </Button>
          </div>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="permissions.data"
          :meta="permissions"
          :filters="filters"
          row-key="slug"
          route-name="/dashboard/permissions"
          :edit-route="can('permissions.update') ? '/dashboard/permissions/edit/:slug' : null"
          :delete-route="can('permissions.delete') ? '/dashboard/permissions/delete/:slug' : null"
          :deletable="can('permissions.delete')"
          :hard-deletable="false"
          :checkable="false"
          :show-group-by="false"
          date-filter-label="Created at"
        >
          <!-- Filters -->
          <template #filters="{ form }">
            <div class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
              >
                Module
              </label>
              <div class="relative">
                <select
                  v-model="form.module"
                  class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 pr-8 text-xs text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 md:text-sm"
                >
                  <option value="">All modules</option>
                  <option
                    v-for="moduleName in modules"
                    :key="moduleName"
                    :value="moduleName"
                  >
                    {{ moduleName }}
                  </option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400"
                />
              </div>
            </div>
          </template>

          <!-- Slug cell -->
          <template #cell-slug="{ value }">
            <span class="font-mono text-xs text-gray-700">{{ value }}</span>
          </template>
        </DataTable>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup lang="ts">
import { Icon } from "@iconify/vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import DataTable from "../../Components/datatables.vue";
import Button from "../../Components/button.vue";
import { usePermission } from "../../../usePermission.js";

// Props
defineProps({
  permissions: {
    type: Object,
    required: true,
  },
  modules: {
    type: Array,
    default: () => [],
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
  { key: "module", label: "Module", data: "module" },
  { key: "description", label: "Description", data: "description" },
  { key: "roles_count", label: "Roles", data: "roles_count" },
];
</script>
