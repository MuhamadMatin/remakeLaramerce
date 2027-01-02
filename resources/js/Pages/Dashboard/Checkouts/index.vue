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
          <h1
            class="text-2xl font-bold text-heading tracking-tight md:text-3xl"
          >
            Checkouts
          </h1>
          <Button
            v-if="can('checkouts.create')"
            href="/dashboard/checkouts/add"
            variant="second"
            size="md"
            icon="lucide:plus"
            class="self-end md:self-auto"
          >
            New Checkout
          </Button>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="checkouts.data"
          :meta="checkouts"
          :filters="filters"
          row-key="id_checkout"
          route-name="/dashboard/checkouts"
          :checkable="is_admin"
          :deletable="is_admin"
          :hard-deletable="is_admin"
          :is-admin="is_admin"
          :bulk-delete-route="is_admin ? '/dashboard/checkouts/bulk-destroy' : ''"
          :bulk-hard-delete-route="is_admin ? '/dashboard/checkouts/bulk-hard-delete' : ''"
          :show-actions="true"
          :show-deleted-filter="can('records.view_deleted')"
          :show-group-by="false"
          date-filter-label="Created at"
          empty-text="Tidak ada checkout yang ditemukan."
        >
          <!-- Filters -->
          <template #filters="{ form }">
            <!-- Status -->
            <div class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-ink-muted"
              >
                Status
              </label>
              <div class="relative">
                <select
                  v-model="form.status"
                  class="block w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink shadow-xs focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                >
                  <option value="">All statuses</option>
                  <option
                    v-for="statusItem in checkout_statuses"
                    :key="statusItem"
                    :value="statusItem"
                  >
                    {{ formatLabel(statusItem) }}
                  </option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                />
              </div>
            </div>

            <!-- Payment status -->
            <div class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-ink-muted"
              >
                Payment Status
              </label>
              <div class="relative">
                <select
                  v-model="form.payment_status"
                  class="block w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink shadow-xs focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                >
                  <option value="">All payments</option>
                  <option
                    v-for="paymentItem in payment_statuses"
                    :key="paymentItem"
                    :value="paymentItem"
                  >
                    {{ formatLabel(paymentItem) }}
                  </option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                />
              </div>
            </div>

            <!-- Shipping method -->
            <div class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-ink-muted"
              >
                Shipping Method
              </label>
              <div class="relative">
                <select
                  v-model="form.shipping_method"
                  class="block w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink shadow-xs focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                >
                  <option value="">All shipping methods</option>
                  <option
                    v-for="shippingItem in shipping_methods"
                    :key="shippingItem.id"
                    :value="shippingItem.id"
                  >
                    {{ shippingItem.name }}
                  </option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                />
              </div>
            </div>
          </template>

          <!-- Empty state -->
          <template #empty>
            <div class="flex flex-col items-center justify-center py-6">
              <Icon
                icon="lucide:shopping-bag"
                class="h-10 w-10 text-ink-subtle"
              />
              <p class="mt-3 text-sm font-medium text-ink">
                Tidak ada checkout yang ditemukan
              </p>
              <p class="mt-1 text-xs text-ink-muted">
                Coba ubah kata kunci pencarian atau filter status checkout.
              </p>
            </div>
          </template>

          <!-- Code cell -->
          <template #cell-checkout_code="{ row }">
            <div class="flex flex-wrap items-center gap-2">
              <Link
                :href="`/dashboard/checkouts/detail/${row.id_checkout}`"
                class="rounded bg-elevated px-2.5 py-1 font-mono text-xs font-semibold text-ink hover:bg-hover transition-colors"
              >
                #{{ row.checkout_code }}
              </Link>
              <Badge
                v-if="row.deleted_at"
                label="Deleted"
                variant="rose"
              />
            </div>
          </template>

          <!-- Recipient cell -->
          <template #cell-recipient_name="{ value }">
            <span class="font-medium text-heading">{{ value || "-" }}</span>
          </template>

          <!-- Items count cell -->
          <template #cell-items_count="{ row }">
            <Link
              :href="`/dashboard/checkouts/detail/${row.id_checkout}`"
              class="inline-flex items-center gap-1.5 rounded-full border border-strong bg-elevated px-2.5 py-1 text-xs font-medium text-ink transition-colors hover:bg-primary hover:text-primary-ink whitespace-nowrap"
            >
              <Icon icon="lucide:shopping-bag" class="h-3.5 w-3.5" />
              <span>{{ row.items_count ?? 0 }} Items</span>
            </Link>
          </template>

          <!-- Shipping cell -->
          <template #cell-shipping_method="{ value }">
            <span class="whitespace-nowrap">{{ formatLabel(value) }}</span>
          </template>

          <!-- Payment cell -->
          <template #cell-payment_status="{ value }">
            <Badge
              :label="formatLabel(value)"
              :variant="paymentBadgeVariant(value)"
            />
          </template>

          <!-- Total cell -->
          <template #cell-total_price="{ row }">
            <div class="flex flex-col whitespace-nowrap">
              <span class="font-semibold text-heading">
                {{ formatCurrency(is_admin ? row.total_price : row.scoped_subtotal) }}
              </span>
              <span
                v-if="is_admin && Number(row.shipping_cost) > 0"
                class="text-xs text-ink-subtle"
              >
                incl. {{ formatCurrency(row.shipping_cost) }} shipping
              </span>
              <span v-else-if="!is_admin" class="text-xs text-ink-subtle">
                {{ row.scoped_qty_total }} unit
              </span>
            </div>
          </template>

          <!-- Status cell -->
          <template #cell-status="{ value }">
            <span
              class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium whitespace-nowrap"
              :class="statusBadgeClass(value)"
            >
              {{ formatLabel(value) }}
            </span>
          </template>

          <!-- Created at cell -->
          <template #cell-created_at="{ value }">
            <span class="whitespace-nowrap">{{ formatDate(value) }}</span>
          </template>

          <!-- Desktop actions -->
          <template #row-actions="{ row }">
            <Link
              :href="`/dashboard/checkouts/detail/${row.id_checkout}`"
              class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-success whitespace-nowrap transition-colors hover:bg-success-surface active:bg-success-solid active:text-success-ink"
              title="View Details"
            >
              <Icon icon="lucide:eye" class="h-4 w-4 shrink-0" />
              <span>View Details</span>
            </Link>
            <Link
              v-if="can('checkouts.update') && !row.deleted_at"
              :href="`/dashboard/checkouts/edit/${row.id_checkout}`"
              class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-info whitespace-nowrap transition-colors hover:bg-info-surface active:bg-info-solid active:text-info-ink"
              title="Edit"
            >
              <Icon icon="lucide:pencil" class="h-4 w-4 shrink-0" />
              <span>Edit</span>
            </Link>
            <button
              v-if="is_admin && !row.deleted_at"
              type="button"
              class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-danger whitespace-nowrap transition-colors hover:bg-danger-surface active:bg-danger-solid active:text-danger-ink cursor-pointer"
              title="Delete"
              @click="confirmDelete(row)"
            >
              <Icon icon="lucide:trash-2" class="h-4 w-4 shrink-0" />
              <span>Delete</span>
            </button>
            <button
              v-if="is_admin && row.deleted_at"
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
              :href="`/dashboard/checkouts/detail/${row.id_checkout}`"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-success whitespace-nowrap transition-colors hover:bg-success-surface active:bg-success-solid active:text-success-ink cursor-pointer"
            >
              <Icon icon="lucide:eye" class="h-4 w-4 shrink-0" />
              <span>View Details</span>
            </Link>
            <Link
              v-if="can('checkouts.update') && !row.deleted_at"
              :href="`/dashboard/checkouts/edit/${row.id_checkout}`"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-info whitespace-nowrap transition-colors hover:bg-info-surface active:bg-info-solid active:text-info-ink cursor-pointer"
            >
              <Icon icon="lucide:pencil" class="h-4 w-4 shrink-0" />
              <span>Edit</span>
            </Link>
            <button
              v-if="is_admin && !row.deleted_at"
              type="button"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-danger whitespace-nowrap transition-colors hover:bg-danger-surface active:bg-danger-solid active:text-danger-ink cursor-pointer"
              @click="confirmDelete(row)"
            >
              <Icon icon="lucide:trash-2" class="h-4 w-4 shrink-0" />
              <span>Delete</span>
            </button>
            <button
              v-if="is_admin && row.deleted_at"
              type="button"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-semibold text-hard-danger whitespace-nowrap transition-colors hover:bg-hard-danger-surface active:bg-hard-danger-solid active:text-danger-ink cursor-pointer"
              @click="confirmHardDelete(row)"
            >
              <Icon icon="lucide:shield-x" class="h-4 w-4 shrink-0" />
              <span>Hard Delete</span>
            </button>
          </template>

          <!-- Product items sub-row -->
          <template #row-subrow="{ row }">
            <div
              v-if="row.items && row.items.length > 0"
              class="px-4 py-2 md:px-6 lg:px-8"
            >
              <div class="divide-y divide-subtle">
                <div
                  v-for="item in row.items"
                  :key="item.id_checkout_item"
                  class="flex items-start gap-3 py-3 min-w-0 md:gap-4"
                >
                  <div
                    class="h-16 w-16 shrink-0 overflow-hidden rounded-md border border-subtle bg-elevated md:h-20 md:w-20"
                  >
                    <img
                      v-if="!failedItemImages[item.id_checkout_item] && resolveImageUrl(item.image_path)"
                      :src="resolveImageUrl(item.image_path)"
                      :alt="item.product_name"
                      class="h-full w-full object-cover"
                      loading="lazy"
                      @error="markItemImageFailed(item.id_checkout_item)"
                    />
                    <div
                      v-else
                      class="flex h-full w-full items-center justify-center text-ink-subtle"
                    >
                      <Icon icon="lucide:image-off" class="h-5 w-5" />
                    </div>
                  </div>

                  <div class="flex flex-col gap-1 min-w-0">
                    <p class="text-sm font-semibold text-heading truncate">
                      {{ item.product_name }}
                    </p>
                    <div class="flex flex-col gap-0.5 text-xs text-ink-muted">
                      <span v-if="item.color">Color: {{ item.color }}</span>
                      <span v-if="item.size">Size: {{ item.size }}</span>
                      <span v-if="!item.color && !item.size && item.variant_name">
                        {{ item.variant_name }}
                      </span>
                      <span>Qty: {{ item.qty }}</span>
                      <span
                        v-if="is_admin && item.store?.name"
                        class="text-ink-subtle"
                      >
                        Store: {{ item.store.name }}
                      </span>
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-2">
                      <span class="text-sm font-semibold text-heading">
                        {{ formatCurrency(item.subtotal) }}
                      </span>
                      <span
                        v-if="item.discount_unit > 0"
                        class="text-xs text-ink-subtle line-through"
                      >
                        {{ formatCurrency(item.price_unit * item.qty) }}
                      </span>
                      <span
                        v-if="item.discount_unit > 0 && item.price_unit > 0"
                        class="rounded bg-danger-solid px-1.5 py-0.5 text-xs font-semibold text-danger-ink"
                      >
                        -{{ Math.round((item.discount_unit / item.price_unit) * 100) }}%
                      </span>
                    </div>
                  </div>
                </div>
              </div>

              <div
                v-if="row.items_count > row.items.length"
                class="pt-1 pb-2"
              >
                <Link
                  :href="`/dashboard/checkouts/detail/${row.id_checkout}`"
                  class="text-xs font-medium text-ink-secondary underline hover:text-heading"
                >
                  +{{ row.items_count - row.items.length }} item lainnya
                </Link>
              </div>
            </div>
          </template>
        </DataTable>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { computed, ref } from "vue";
import { Link, router } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import DataTable from "../../Components/datatables.vue";
import Button from "../../Components/button.vue";
import Badge from "../../Components/badge.vue";
import { usePermission } from "../../../usePermission.js";
import { formatCurrency } from "../../../formatCurrency.js";
import { resolveImageUrl } from "../../../resolveImageUrl.js";

// Props
const props = defineProps({
  checkouts: {
    type: Object,
    required: true,
  },
  checkout_statuses: {
    type: Array,
    default: () => ["new", "processing", "shipped", "delivered", "canceled"],
  },
  payment_statuses: {
    type: Array,
    default: () => ["unpaid", "paid", "refunded"],
  },
  shipping_methods: {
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
const { can } = usePermission();

// Image fallback
const failedItemImages = ref({});

function markItemImageFailed(itemId) {
  failedItemImages.value = { ...failedItemImages.value, [itemId]: true };
}

// Columns
const columns = computed(() => {
  const baseColumns = [
    { key: "checkout_code", label: "Code", data: "checkout_code" },
    { key: "recipient_name", label: "Recipient", data: "recipient_name" },
    {
      key: "items_count",
      label: "Items",
      data: "items_count",
      sortable: false,
    },
    { key: "shipping_method", label: "Shipping", data: "shipping_method" },
    { key: "payment_status", label: "Payment", data: "payment_status" },
    {
      key: "total_price",
      label: props.is_admin ? "Total" : "Store Subtotal",
      data: "total_price",
    },
    { key: "status", label: "Status", data: "status" },
    { key: "created_at", label: "Created At", data: "created_at" },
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

// Delete handlers
async function confirmDelete(checkoutItem) {
  const result = await Swal.fire({
    title: "Batalkan & hapus checkout?",
    text: `Checkout #${checkoutItem.checkout_code} akan dibatalkan (stok dikembalikan) dan dipindahkan ke daftar terhapus.`,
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
    router.delete(`/dashboard/checkouts/delete/${checkoutItem.id_checkout}`, {
      preserveScroll: true,
    });
  }
}

async function confirmHardDelete(checkoutItem) {
  const result = await Swal.fire({
    title: "Hapus permanen checkout?",
    text: `Checkout #${checkoutItem.checkout_code} beserta item dan vouchernya akan dihapus permanen.`,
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
    confirmButtonText: "Hapus permanen",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.delete(`/dashboard/checkouts/hard-delete/${checkoutItem.id_checkout}`, {
      preserveScroll: true,
    });
  }
}

// Formatters
function formatLabel(rawValue) {
  if (!rawValue) return "-";
  return String(rawValue)
    .replace(/_/g, " ")
    .replace(/\b\w/g, (char) => char.toUpperCase());
}

function formatDate(rawDate) {
  if (!rawDate) return "-";
  const dateObj = new Date(rawDate);
  if (Number.isNaN(dateObj.getTime())) return rawDate;
  return new Intl.DateTimeFormat("en-US", {
    month: "short",
    day: "2-digit",
    year: "numeric",
  }).format(dateObj);
}

function statusBadgeClass(status) {
  if (status === "shipped") {
    return "border-info-border bg-info-surface text-info";
  }
  if (status === "delivered") {
    return "border-success-border bg-success-surface text-success";
  }
  if (status === "processing") {
    return "border-warning-border bg-warning-surface text-warning";
  }
  if (status === "canceled") {
    return "border-cancelled-border bg-cancelled-surface text-cancelled";
  }
  return "border-strong bg-elevated text-ink-label";
}

function paymentBadgeVariant(paymentStatus) {
  if (paymentStatus === "paid") return "emerald";
  if (paymentStatus === "unpaid") return "amber";
  return "default";
}
</script>
