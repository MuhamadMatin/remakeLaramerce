<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-dashboard text-ink flex flex-col font-sans"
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
              class="text-2xl font-bold text-heading tracking-tight md:text-3xl"
            >
              Customers
            </h1>
            <p class="text-xs text-ink-muted md:text-sm">
              {{
                isAdmin
                  ? "Kelola daftar pelanggan, alamat pengiriman, dan ringkasan transaksi."
                  : "Daftar pelanggan yang pernah bertransaksi pada toko Anda (read-only)."
              }}
            </p>
          </div>
          <Button
            v-if="can('customers.create')"
            href="/dashboard/customers/add"
            variant="second"
            size="md"
            icon="lucide:plus"
            class="self-end md:self-auto"
          >
            New Customer
          </Button>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="customers.data"
          :meta="customers"
          :filters="filters"
          row-key="username"
          route-name="/dashboard/customers"
          :deletable="can('customers.delete')"
          :checkable="
            canAny([
              'customers.delete',
              'customers.hard_delete',
              'customers.reset_password',
            ])
          "
          :hard-deletable="can('customers.hard_delete')"
          :bulk-delete-route="
            can('customers.delete') ? '/dashboard/customers/bulk-destroy' : ''
          "
          :bulk-hard-delete-route="
            can('customers.hard_delete')
              ? '/dashboard/customers/bulk-hard-delete'
              : ''
          "
          :bulk-reset-password-route="
            can('customers.reset_password')
              ? '/dashboard/customers/bulk-reset-password'
              : ''
          "
          :show-actions="true"
          :show-deleted-filter="can('records.view_deleted')"
          :show-group-by="false"
          date-filter-label="Joined at"
        >
          <!-- Filters -->
          <template #filters="{ form }">
            <!-- Provider filter -->
            <div class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-ink-muted"
              >
                Login Provider
              </label>
              <div class="relative">
                <select
                  v-model="form.provider_auth"
                  class="block w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink shadow-xs focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                >
                  <option value="">All providers</option>
                  <option value="email">Email</option>
                  <option value="google">Google</option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                />
              </div>
            </div>
          </template>

          <!-- Name link cell -->
          <template #cell-name="{ row }">
            <Link
              :href="`/dashboard/customers/detail/${row.username}`"
              class="font-semibold text-ink hover:text-ink-secondary transition-colors"
            >
              {{ row.name }}
            </Link>
          </template>

          <!-- Provider cell -->
          <template #cell-provider_auth="{ value }">
            <Badge
              :label="value === 'google' ? 'Google' : 'Email'"
              :variant="value === 'google' ? 'blue' : 'default'"
            />
          </template>

          <!-- Orders cell -->
          <template #cell-orders_count="{ value }">
            <span class="font-medium text-ink-strong">
              {{ value ?? 0 }}
            </span>
          </template>

          <!-- Total spent cell -->
          <template #cell-total_spent="{ value }">
            <span class="font-semibold text-ink">
              {{ formatCurrency(value ?? 0) }}
            </span>
          </template>

          <!-- Desktop actions -->
          <template #row-actions="{ row }">
            <Link
              :href="`/dashboard/customers/detail/${row.username}`"
              class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-success whitespace-nowrap transition-colors hover:bg-success-surface active:bg-success-solid active:text-success-ink"
              title="Detail Customer"
            >
              <Icon icon="lucide:eye" class="h-4 w-4 shrink-0" />
              <span>Detail</span>
            </Link>
            <button
              v-if="can('customers.reset_password') && !row.deleted_at"
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-warning whitespace-nowrap transition-colors hover:bg-warning-surface active:bg-warning-solid active:text-warning-ink cursor-pointer"
              title="Reset Password"
              @click="confirmResetPassword(row)"
            >
              <Icon icon="lucide:key-round" class="h-4 w-4 shrink-0" />
              <span>Reset Password</span>
            </button>
            <button
              v-if="can('customers.delete') && !row.deleted_at"
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-danger whitespace-nowrap transition-colors hover:bg-danger-surface active:bg-danger-solid active:text-danger-ink cursor-pointer"
              title="Delete"
              @click="confirmDelete(row)"
            >
              <Icon icon="lucide:trash-2" class="h-4 w-4 shrink-0" />
              <span>Delete</span>
            </button>
            <button
              v-if="can('customers.hard_delete')"
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-semibold text-hard-danger whitespace-nowrap transition-colors hover:bg-hard-danger-surface active:bg-hard-danger-solid active:text-danger-ink cursor-pointer"
              title="Hard Delete (Permanen)"
              @click="confirmHardDelete(row)"
            >
              <Icon icon="lucide:shield-x" class="h-4 w-4 shrink-0" />
              <span>Hard Delete</span>
            </button>
          </template>

          <!-- Mobile actions -->
          <template #row-actions-mobile="{ row }">
            <Link
              :href="`/dashboard/customers/detail/${row.username}`"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-success whitespace-nowrap transition-colors hover:bg-success-surface active:bg-success-solid active:text-success-ink cursor-pointer"
            >
              <Icon icon="lucide:eye" class="h-4 w-4" />
              Detail
            </Link>
            <button
              v-if="can('customers.reset_password') && !row.deleted_at"
              type="button"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-warning whitespace-nowrap transition-colors hover:bg-warning-surface active:bg-warning-solid active:text-warning-ink cursor-pointer"
              @click="confirmResetPassword(row)"
            >
              <Icon icon="lucide:key-round" class="h-4 w-4" />
              Reset Password
            </button>
            <button
              v-if="can('customers.delete') && !row.deleted_at"
              type="button"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-danger whitespace-nowrap transition-colors hover:bg-danger-surface active:bg-danger-solid active:text-danger-ink cursor-pointer"
              @click="confirmDelete(row)"
            >
              <Icon icon="lucide:trash-2" class="h-4 w-4" />
              Delete
            </button>
            <button
              v-if="can('customers.hard_delete')"
              type="button"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-semibold text-hard-danger whitespace-nowrap transition-colors hover:bg-hard-danger-surface active:bg-hard-danger-solid active:text-danger-ink cursor-pointer"
              @click="confirmHardDelete(row)"
            >
              <Icon icon="lucide:shield-x" class="h-4 w-4" />
              Hard Delete
            </button>
          </template>
        </DataTable>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import DataTable from "../../Components/datatables.vue";
import Button from "../../Components/button.vue";
import Badge from "../../Components/badge.vue";
import { usePermission } from "../../../usePermission.js";
import { formatCurrency } from "../../../formatCurrency.js";

// Props
const props = defineProps({
  customers: {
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
const isAdmin = computed(() => Boolean(props.is_admin));

// Columns
const columns = computed(() => {
  const baseColumns = [
    { key: "name", label: "Nama", data: "name" },
    { key: "username", label: "Username", data: "username" },
    { key: "email", label: "Email", data: "email" },
    { key: "number_phone", label: "Phone", data: "number_phone" },
    { key: "provider_auth", label: "Provider", data: "provider_auth" },
    {
      key: "orders_count",
      label: isAdmin.value ? "Orders" : "Store Orders",
      data: "orders_count",
      sortable: false,
    },
    {
      key: "total_spent",
      label: isAdmin.value ? "Total Spent" : "Store Spent",
      data: "total_spent",
      sortable: false,
    },
    {
      key: "created_at",
      label: "Joined At",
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

// Action handlers
async function confirmResetPassword(row) {
  const result = await Swal.fire({
    title: "Reset password customer?",
    text: `Password untuk ${row.name} (@${row.username}) akan direset ke password default sistem.`,
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    buttonsStyling: false,
    customClass: {
      confirmButton:
        "rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-ink hover:bg-primary-hover transition-colors cursor-pointer",
      cancelButton:
        "rounded-lg border border-strong bg-elevated px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors cursor-pointer",
    },
    confirmButtonText: "Ya, reset",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.put(`/dashboard/customers/reset-password/${row.username}`);
  }
}

async function confirmDelete(row) {
  const result = await Swal.fire({
    title: "Hapus customer?",
    text: `Akun customer ${row.name} (@${row.username}) akan dipindahkan ke daftar terhapus.`,
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    buttonsStyling: false,
    customClass: {
      confirmButton:
        "rounded-lg bg-danger-solid px-4 py-2 text-sm font-medium text-danger-ink hover:bg-danger-solid-hover transition-colors cursor-pointer",
      cancelButton:
        "rounded-lg border border-strong bg-elevated px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors cursor-pointer",
    },
    confirmButtonText: "Ya, hapus",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.delete(`/dashboard/customers/delete/${row.username}`);
  }
}

async function confirmHardDelete(row) {
  const result = await Swal.fire({
    title: "Hapus permanen customer?",
    text: `Akun ${row.name} (@${row.username}) akan dihapus permanen dari database dan tidak dapat dikembalikan.`,
    icon: "error",
    showCancelButton: true,
    reverseButtons: true,
    buttonsStyling: false,
    customClass: {
      confirmButton:
        "rounded-lg bg-hard-danger-solid px-4 py-2 text-sm font-medium text-danger-ink hover:bg-hard-danger-solid-hover transition-colors cursor-pointer",
      cancelButton:
        "rounded-lg border border-strong bg-elevated px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors cursor-pointer",
    },
    confirmButtonText: "Ya, hapus permanen",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.delete(`/dashboard/customers/hard-delete/${row.username}`);
  }
}
</script>
