<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-[#f8fafc] text-gray-900 flex flex-col font-sans"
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
            class="text-2xl md:text-3xl font-bold text-gray-950 tracking-tight"
          >
            Users
          </h1>
          <Button
            href="/dashboard/users/add"
            variant="second"
            size="md"
            icon="lucide:plus"
            class="w-full md:w-auto"
          >
            New User
          </Button>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="users.data"
          :meta="users"
          :filters="filters"
          row-key="username"
          route-name="/dashboard/users"
          bulk-delete-route="/dashboard/users/bulk-destroy"
          edit-route="/dashboard/users/edit/:username"
          delete-route="/dashboard/users/delete/:username"
          reset-password-route="/dashboard/users/reset-password/:username"
          bulk-reset-password-route="/dashboard/users/bulk-reset-password"
          show-deleted-filter
          date-filter-label="Created at"
        />
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { computed } from "vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import DataTable from "../../Components/datatables.vue";
import Button from "../../Components/button.vue";

// Props
const props = defineProps({
  users: {
    type: Object,
  },
  filters: {
    type: Object,
  },
});

// Columns
const columns = computed(() => {
  const baseColumns = [
    { key: "name", label: "Nama", data: "name" },
    { key: "username", label: "Username", data: "username" },
    { key: "number_phone", label: "Phone", data: "number_phone" },
    { key: "photo", label: "photo", data: "photo", type: "image" },
    { key: "provider_auth", label: "Login With", data: "provider_auth" },
  ];

  if (
    props.filters?.deleted_records === "with" ||
    props.filters?.deleted_records === "only"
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
