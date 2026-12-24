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
            Brands
          </h1>
          <Button
            v-if="can('brands.create')"
            href="/dashboard/brands/add"
            variant="second"
            size="md"
            icon="lucide:plus"
            class="self-end md:self-auto"
          >
            New Brand
          </Button>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="brands.data"
          :meta="brands"
          :filters="filters"
          row-key="id_brand"
          route-name="/dashboard/brands"
          :edit-route="can('brands.update') ? '/dashboard/brands/edit/:slug' : null"
          :delete-route="can('brands.delete') ? '/dashboard/brands/delete/:slug' : null"
          :bulk-delete-route="can('brands.delete') ? '/dashboard/brands/bulk-destroy' : ''"
          :deletable="can('brands.delete')"
          :checkable="can('brands.delete')"
          :hard-deletable="can('brands.hard_delete')"
          :show-actions="canAny(['brands.update', 'brands.delete', 'brands.hard_delete'])"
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
  brands: {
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
  { key: "image_path", label: "Image", data: "image_path", type: "image" },
];
</script>
