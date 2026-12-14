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
            {{ pageTitle }}
          </h1>
          <Button
            v-if="canCreateUser"
            href="/dashboard/users/add"
            variant="second"
            size="md"
            icon="lucide:plus"
            class="w-full md:w-auto"
          >
            {{ createButtonLabel }}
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
          :edit-route="canUpdateUser ? '/dashboard/users/edit/:username' : null"
          :delete-route="
            canDeleteUser ? '/dashboard/users/delete/:username' : null
          "
          :bulk-delete-route="
            canDeleteUser ? '/dashboard/users/bulk-destroy' : ''
          "
          :deletable="canDeleteUser"
          :hard-deletable="can('users.hard_delete')"
          :hard-delete-route="
            can('users.hard_delete')
              ? '/dashboard/users/hard-delete/:username'
              : null
          "
          :bulk-hard-delete-route="
            can('users.hard_delete') ? '/dashboard/users/bulk-hard-delete' : ''
          "
          :reset-password-route="
            can('users.reset_password')
              ? '/dashboard/users/reset-password/:username'
              : null
          "
          :bulk-reset-password-route="
            can('users.reset_password')
              ? '/dashboard/users/bulk-reset-password'
              : ''
          "
          :show-deleted-filter="can('records.view_deleted')"
          date-filter-label="Created at"
        >
          <!-- Role filter -->
          <template v-if="!isStaffMode && roles.length > 0" #filters="{ form }">
            <div class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
              >
                Role
              </label>
              <div class="relative">
                <select
                  v-model="form.role_id"
                  class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 pr-8 text-xs text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 md:text-sm"
                >
                  <option value="">All roles</option>
                  <option
                    v-for="roleItem in roles"
                    :key="roleItem.id_role"
                    :value="roleItem.id_role"
                  >
                    {{ roleItem.name }}
                  </option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400"
                />
              </div>
            </div>
          </template>

          <!-- Role badge cell -->
          <template #cell-role="{ row }">
            <Badge
              :label="row.role?.name || 'Unassigned'"
              :variant="resolveRoleVariant(row.role?.slug)"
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
  users: {
    type: Object,
    required: true,
  },
  roles: {
    type: Array,
    default: () => [],
  },
  is_staff_mode: {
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
const isStaffMode = computed(() => Boolean(props.is_staff_mode));
const canCreateUser = computed(() => canAny(["users.create", "staff.create"]));
const canUpdateUser = computed(() => canAny(["users.update", "staff.update"]));
const canDeleteUser = computed(() => canAny(["users.delete", "staff.delete"]));

// Labels
const pageTitle = computed(() => (isStaffMode.value ? "Staff" : "Users"));
const createButtonLabel = computed(() =>
  isStaffMode.value ? "New Staff" : "New User",
);

// Role badge variant
function resolveRoleVariant(slug) {
  if (slug === "admin") return "rose";
  if (slug === "owner") return "amber";
  if (slug === "staff") return "emerald";
  return "default";
}

// Columns
const columns = computed(() => {
  const baseColumns = [
    { key: "name", label: "Nama", data: "name" },
    { key: "username", label: "Username", data: "username" },
    { key: "role", label: "Role", data: "role.name", sortable: false },
    { key: "number_phone", label: "Phone", data: "number_phone" },
    { key: "provider_auth", label: "Login With", data: "provider_auth" },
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
