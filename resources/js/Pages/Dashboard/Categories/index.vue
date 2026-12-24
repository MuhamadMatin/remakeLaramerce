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
          <h1
            class="text-2xl font-bold text-gray-950 tracking-tight md:text-3xl"
          >
            Category
          </h1>
          <Button
            v-if="can('categories.create')"
            href="/dashboard/categories/add"
            variant="second"
            size="md"
            icon="lucide:plus"
            class="self-end md:self-auto"
          >
            New Category
          </Button>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="categories.data"
          :meta="categories"
          :filters="filters"
          row-key="id_category"
          route-name="/dashboard/categories"
          :edit-route="can('categories.update') ? '/dashboard/categories/edit/:slug' : null"
          :delete-route="can('categories.delete') ? '/dashboard/categories/delete/:slug' : null"
          :bulk-delete-route="can('categories.delete') ? '/dashboard/categories/bulk-destroy' : ''"
          :deletable="can('categories.delete')"
          :checkable="can('categories.delete')"
          :hard-deletable="can('categories.hard_delete')"
          :show-actions="canAny(['categories.update', 'categories.delete', 'categories.hard_delete'])"
          date-filter-label="Created at"
        />
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import DataTable from "../../Components/datatables.vue";
import Button from "../../Components/button.vue";
import { usePermission } from "../../../usePermission.js";

// Props
defineProps({
  categories: {
    type: Object,
    required: true,
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
});

// Permissions
const { can, canAny } = usePermission();

// Columns
const columns = [
  { key: "name", label: "Nama", data: "name" },
  { key: "slug", label: "Slug", data: "slug" },
  { key: "description", label: "Deskripsi", data: "description" },
];
</script>
