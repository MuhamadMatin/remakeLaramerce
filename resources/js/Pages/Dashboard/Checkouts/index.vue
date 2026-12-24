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
          class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
          <div class="flex flex-col gap-1">
            <h1
              class="text-2xl font-bold text-gray-950 tracking-tight md:text-3xl"
            >
              Checkouts
            </h1>
            <p class="text-xs text-gray-500 md:text-sm">
              Lacak, kelola, dan perbarui status checkout {{ is_admin ? "seluruh toko." : "toko Anda." }}
            </p>
          </div>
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

        <!-- Controls -->
        <div
          class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs flex flex-col gap-4"
        >
          <div class="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-5">
            <!-- Search -->
            <div class="relative md:col-span-2 lg:col-span-2">
              <Icon
                icon="lucide:search"
                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
              />
              <input
                v-model="filterState.search"
                type="text"
                placeholder="Cari kode ORD- atau nama penerima..."
                class="w-full rounded-lg border border-gray-300 bg-white pl-9 pr-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 transition-all"
                @input="handleSearchInput"
              />
            </div>

            <!-- Sort -->
            <div class="relative">
              <select
                v-model="filterState.sort"
                class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 transition-all"
                @change="applyFilters(1)"
              >
                <option value="newest">Newest First</option>
                <option value="oldest">Oldest First</option>
                <option value="highest">Highest Total</option>
                <option value="lowest">Lowest Total</option>
              </select>
              <Icon
                icon="lucide:chevron-down"
                class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
              />
            </div>

            <!-- Payment filter -->
            <div class="relative">
              <select
                v-model="filterState.payment_status"
                class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 transition-all"
                @change="applyFilters(1)"
              >
                <option value="">All Payments</option>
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
                class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
              />
            </div>

            <!-- Deleted filter -->
            <div v-if="can('records.view_deleted')" class="relative">
              <select
                v-model="filterState.deleted_records"
                class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 transition-all"
                @change="applyFilters(1)"
              >
                <option value="">Active Records</option>
                <option value="with">With Deleted</option>
                <option value="only">Deleted Only</option>
              </select>
              <Icon
                icon="lucide:chevron-down"
                class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
              />
            </div>
          </div>

          <!-- Date filters -->
          <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div class="flex flex-col gap-2 md:flex-row md:items-center">
              <div class="flex items-center gap-2">
                <span class="text-xs font-medium text-gray-500">From</span>
                <input
                  v-model="filterState.date_from"
                  type="date"
                  class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                  @change="applyFilters(1)"
                />
              </div>
              <div class="flex items-center gap-2">
                <span class="text-xs font-medium text-gray-500">To</span>
                <input
                  v-model="filterState.date_to"
                  type="date"
                  class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                  @change="applyFilters(1)"
                />
              </div>
            </div>

            <button
              v-if="hasActiveFilters"
              type="button"
              class="self-end rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-xs transition-colors hover:bg-gray-50 cursor-pointer md:self-auto"
              @click="resetFilters"
            >
              Reset filter
            </button>
          </div>
        </div>

        <!-- Status pills -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
          <button
            v-for="pill in statusPills"
            :key="pill.value"
            type="button"
            class="whitespace-nowrap rounded-full px-4 py-2 text-sm font-medium transition-colors cursor-pointer"
            :class="
              filterState.status === pill.value
                ? 'bg-gray-950 text-white'
                : 'border border-gray-300 bg-white text-gray-600 hover:border-gray-900 hover:text-gray-900'
            "
            @click="selectStatus(pill.value)"
          >
            {{ pill.label }} ({{ formatCount(status_counts?.[pill.value] ?? 0) }})
          </button>
        </div>

        <!-- Bulk bar -->
        <div
          v-if="is_admin && checkouts.data.length > 0"
          class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 md:flex-row md:items-center md:justify-between"
        >
          <label class="inline-flex items-center gap-2.5 text-xs font-medium text-gray-700 cursor-pointer md:text-sm">
            <input
              type="checkbox"
              :checked="allPageSelected"
              class="h-4 w-4 rounded border-gray-300 accent-gray-900"
              @change="toggleSelectAll"
            />
            <span>
              {{ selectedIds.length > 0 ? `${selectedIds.length} checkout dipilih` : "Pilih semua di halaman ini" }}
            </span>
          </label>

          <div v-if="selectedIds.length > 0" class="flex flex-wrap items-center justify-end gap-2">
            <Button
              type="button"
              variant="third"
              size="md"
              icon="lucide:trash-2"
              @click="confirmBulkDelete"
            >
              Bulk Soft Delete
            </Button>
            <Button
              type="button"
              variant="third"
              size="md"
              icon="lucide:x-circle"
              class="border-rose-300 text-rose-700 hover:bg-rose-50"
              @click="confirmBulkHardDelete"
            >
              Bulk Hard Delete
            </Button>
          </div>
        </div>

        <!-- Empty state -->
        <div
          v-if="checkouts.data.length === 0"
          class="rounded-xl border border-gray-200 bg-white px-6 py-16 text-center shadow-xs"
        >
          <Icon
            icon="lucide:shopping-bag"
            class="mx-auto h-10 w-10 text-gray-300"
          />
          <p class="mt-3 text-sm font-medium text-gray-900">
            Tidak ada checkout yang ditemukan
          </p>
          <p class="mt-1 text-xs text-gray-500">
            Coba ubah kata kunci pencarian atau filter status checkout.
          </p>
        </div>

        <!-- Checkout cards -->
        <div v-else class="flex flex-col gap-5">
          <article
            v-for="checkoutItem in checkouts.data"
            :key="checkoutItem.id_checkout"
            class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs transition-colors md:p-6"
            :class="selectedIds.includes(checkoutItem.id_checkout) ? 'border-gray-900' : ''"
          >
            <!-- Card header -->
            <div
              class="flex flex-col gap-3 pb-4 border-b border-gray-100 md:flex-row md:items-center md:justify-between"
            >
              <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-3 gap-y-2 text-xs md:text-sm">
                <input
                  v-if="is_admin"
                  type="checkbox"
                  :checked="selectedIds.includes(checkoutItem.id_checkout)"
                  class="h-4 w-4 rounded border-gray-300 accent-gray-900 cursor-pointer"
                  @change="toggleRow(checkoutItem.id_checkout)"
                />
                <span class="rounded bg-gray-100 px-2.5 py-1 font-mono text-xs font-semibold text-gray-900">
                  #{{ checkoutItem.checkout_code }}
                </span>
                <span class="text-gray-500">
                  {{ formatDate(checkoutItem.created_at) }}
                </span>
                <span class="hidden text-gray-300 md:inline">|</span>
                <span class="text-gray-600">
                  {{ checkoutItem.recipient_name }}
                </span>
                <span class="hidden text-gray-300 md:inline">|</span>
                <span class="text-gray-600">
                  Shipping: <span class="font-medium text-gray-900">{{ formatLabel(checkoutItem.shipping_method) }}</span>
                </span>
              </div>

              <div class="flex shrink-0 items-center justify-end gap-2 whitespace-nowrap">
                <Badge
                  v-if="checkoutItem.deleted_at"
                  label="Deleted"
                  variant="rose"
                />
                <Badge
                  :label="formatLabel(checkoutItem.payment_status)"
                  :variant="paymentBadgeVariant(checkoutItem.payment_status)"
                />
                <Badge
                  :label="formatLabel(checkoutItem.status)"
                  :variant="statusBadgeVariant(checkoutItem.status)"
                />
              </div>
            </div>

            <!-- Items -->
            <div class="divide-y divide-gray-100">
              <div
                v-for="item in checkoutItem.items"
                :key="item.id_checkout_item"
                class="flex flex-col gap-3 py-4 md:flex-row md:items-center md:justify-between"
              >
                <div class="flex items-start gap-3 md:items-center md:gap-4 min-w-0">
                  <div
                    class="h-16 w-16 shrink-0 overflow-hidden rounded-md border border-gray-200 bg-gray-50 md:h-20 md:w-20"
                  >
                    <img
                      v-if="resolveImageUrl(item.image_path)"
                      :src="resolveImageUrl(item.image_path)"
                      :alt="item.product_name"
                      class="h-full w-full object-cover"
                      loading="lazy"
                    />
                    <div
                      v-else
                      class="flex h-full w-full items-center justify-center text-gray-300"
                    >
                      <Icon icon="lucide:image-off" class="h-5 w-5" />
                    </div>
                  </div>

                  <div class="flex flex-col gap-1 min-w-0">
                    <p class="text-sm font-semibold text-gray-950 truncate">
                      {{ item.product_name }}
                    </p>
                    <p class="text-xs text-gray-500">
                      <span v-if="item.color">Color: {{ item.color }} · </span>
                      <span v-if="item.size">Size: {{ item.size }} · </span>
                      <span v-if="!item.color && !item.size && item.variant_name">{{ item.variant_name }} · </span>
                      Qty: {{ item.qty }}
                    </p>
                    <p v-if="is_admin && item.store?.name" class="text-xs text-gray-400">
                      Store: {{ item.store.name }}
                    </p>
                  </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 md:justify-end">
                  <span
                    v-if="item.discount_unit > 0 && item.price_unit > 0"
                    class="rounded bg-rose-600 px-1.5 py-0.5 text-xs font-semibold text-white"
                  >
                    -{{ Math.round((item.discount_unit / item.price_unit) * 100) }}%
                  </span>
                  <span
                    v-if="item.discount_unit > 0"
                    class="text-xs text-gray-400 line-through"
                  >
                    {{ formatCurrency(item.price_unit * item.qty) }}
                  </span>
                  <span class="text-sm font-semibold text-gray-950">
                    {{ formatCurrency(item.subtotal) }}
                  </span>
                </div>
              </div>
            </div>

            <div
              v-if="checkoutItem.items_count > checkoutItem.items.length"
              class="pb-3"
            >
              <Link
                :href="`/dashboard/checkouts/detail/${checkoutItem.id_checkout}`"
                class="text-xs font-medium text-gray-600 underline hover:text-gray-950"
              >
                +{{ checkoutItem.items_count - checkoutItem.items.length }} item lainnya
              </Link>
            </div>

            <!-- Card footer -->
            <div
              class="flex flex-col gap-3 pt-4 border-t border-gray-100 md:flex-row md:items-center md:justify-between"
            >
              <div class="flex flex-wrap items-baseline gap-2">
                <span class="text-xs text-gray-500 md:text-sm">
                  {{ is_admin ? "Total" : "Store Subtotal" }}
                </span>
                <span class="text-base font-bold text-gray-950 md:text-lg">
                  {{ formatCurrency(is_admin ? checkoutItem.total_price : checkoutItem.scoped_subtotal) }}
                </span>
                <span v-if="is_admin && checkoutItem.shipping_cost > 0" class="text-xs text-gray-400">
                  (incl. {{ formatCurrency(checkoutItem.shipping_cost) }} shipping)
                </span>
                <span v-if="!is_admin" class="text-xs text-gray-400">
                  ({{ checkoutItem.scoped_qty_total }} unit)
                </span>
              </div>

              <div class="flex flex-wrap items-center justify-end gap-2">
                <Button
                  :href="`/dashboard/checkouts/detail/${checkoutItem.id_checkout}`"
                  variant="third"
                  size="md"
                >
                  View Details
                </Button>
                <Button
                  v-if="can('checkouts.update') && !checkoutItem.deleted_at"
                  :href="`/dashboard/checkouts/edit/${checkoutItem.id_checkout}`"
                  variant="second"
                  size="md"
                >
                  Edit
                </Button>
                <Button
                  v-if="is_admin && !checkoutItem.deleted_at"
                  type="button"
                  variant="third"
                  size="md"
                  icon="lucide:trash-2"
                  @click="confirmDelete(checkoutItem)"
                >
                  Delete
                </Button>
                <Button
                  v-if="is_admin && checkoutItem.deleted_at"
                  type="button"
                  variant="third"
                  size="md"
                  icon="lucide:x-circle"
                  class="border-rose-300 text-rose-700 hover:bg-rose-50"
                  @click="confirmHardDelete(checkoutItem)"
                >
                  Hard Delete
                </Button>
              </div>
            </div>
          </article>
        </div>

        <!-- Pagination -->
        <div
          v-if="checkouts.total > 0"
          class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-xs md:flex-row md:items-center md:justify-between"
        >
          <div class="flex flex-wrap items-center gap-3 text-xs text-gray-600 md:text-sm">
            <span>
              Menampilkan <span class="font-semibold text-gray-900">{{ checkouts.from ?? 0 }}</span>–<span class="font-semibold text-gray-900">{{ checkouts.to ?? 0 }}</span>
              dari <span class="font-semibold text-gray-900">{{ formatCount(checkouts.total) }}</span> checkout
            </span>
            <select
              v-model.number="filterState.per_page"
              class="rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none"
              @change="applyFilters(1)"
            >
              <option :value="10">10 / halaman</option>
              <option :value="25">25 / halaman</option>
              <option :value="50">50 / halaman</option>
            </select>
          </div>

          <div class="flex flex-wrap items-center justify-end gap-2">
            <Button
              type="button"
              variant="third"
              size="md"
              :disabled="checkouts.current_page <= 1"
              @click="applyFilters(checkouts.current_page - 1)"
            >
              Previous
            </Button>
            <span class="px-2 text-xs font-medium text-gray-700 md:text-sm">
              Page {{ checkouts.current_page }} / {{ checkouts.last_page }}
            </span>
            <Button
              type="button"
              variant="third"
              size="md"
              :disabled="checkouts.current_page >= checkouts.last_page"
              @click="applyFilters(checkouts.current_page + 1)"
            >
              Next
            </Button>
          </div>
        </div>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { ref, reactive, computed } from "vue";
import { Link, router } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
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
  status_counts: {
    type: Object,
    default: () => ({}),
  },
  payment_statuses: {
    type: Array,
    default: () => ["unpaid", "paid", "refunded"],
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

// Status pills
const statusPills = [
  { value: "all", label: "All" },
  { value: "new", label: "New" },
  { value: "processing", label: "Processing" },
  { value: "shipped", label: "Shipped" },
  { value: "delivered", label: "Delivered" },
  { value: "canceled", label: "Canceled" },
];

// Filter state
const filterState = reactive({
  search: props.filters?.search ?? "",
  status: props.filters?.status ?? "all",
  payment_status: props.filters?.payment_status ?? "",
  sort: props.filters?.sort ?? "newest",
  per_page: Number(props.filters?.per_page ?? 10),
  date_from: props.filters?.date_from ?? "",
  date_to: props.filters?.date_to ?? "",
  deleted_records: props.filters?.deleted_records ?? "",
});

const hasActiveFilters = computed(() =>
  Boolean(
    filterState.search ||
      filterState.status !== "all" ||
      filterState.payment_status ||
      filterState.date_from ||
      filterState.date_to ||
      filterState.deleted_records,
  ),
);

// Selection
const selectedIds = ref([]);
let searchTimer = null;

const allPageSelected = computed(() => {
  const rows = props.checkouts?.data ?? [];
  if (!rows.length) return false;
  return rows.every((row) => selectedIds.value.includes(row.id_checkout));
});

function toggleSelectAll() {
  const rows = props.checkouts?.data ?? [];
  if (allPageSelected.value) {
    selectedIds.value = [];
  } else {
    selectedIds.value = rows.map((row) => row.id_checkout);
  }
}

function toggleRow(checkoutId) {
  if (selectedIds.value.includes(checkoutId)) {
    selectedIds.value = selectedIds.value.filter((item) => item !== checkoutId);
  } else {
    selectedIds.value.push(checkoutId);
  }
}

// Navigation
function buildQueryParams(pageNumber) {
  const params = {
    page: pageNumber,
    per_page: filterState.per_page,
    sort: filterState.sort,
  };
  if (filterState.search.trim()) params.search = filterState.search.trim();
  if (filterState.status && filterState.status !== "all") {
    params.status = filterState.status;
  }
  if (filterState.payment_status) params.payment_status = filterState.payment_status;
  if (filterState.date_from) params.date_from = filterState.date_from;
  if (filterState.date_to) params.date_to = filterState.date_to;
  if (filterState.deleted_records) params.deleted_records = filterState.deleted_records;
  return params;
}

function applyFilters(pageNumber = 1) {
  selectedIds.value = [];
  router.get("/dashboard/checkouts", buildQueryParams(pageNumber), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
}

function selectStatus(statusValue) {
  filterState.status = statusValue;
  applyFilters(1);
}

function handleSearchInput() {
  if (searchTimer) {
    clearTimeout(searchTimer);
  }
  searchTimer = setTimeout(() => {
    applyFilters(1);
  }, 350);
}

function resetFilters() {
  filterState.search = "";
  filterState.status = "all";
  filterState.payment_status = "";
  filterState.sort = "newest";
  filterState.per_page = 10;
  filterState.date_from = "";
  filterState.date_to = "";
  filterState.deleted_records = "";
  applyFilters(1);
}

// Delete handlers
async function confirmDelete(checkoutItem) {
  const result = await Swal.fire({
    title: "Batalkan & hapus checkout?",
    text: `Checkout #${checkoutItem.checkout_code} akan dibatalkan (stok dikembalikan) dan dipindahkan ke daftar terhapus.`,
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#111827",
    cancelButtonColor: "#9ca3af",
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
    confirmButtonColor: "#dc2626",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Hapus permanen",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.delete(`/dashboard/checkouts/hard-delete/${checkoutItem.id_checkout}`, {
      preserveScroll: true,
    });
  }
}

async function confirmBulkDelete() {
  const result = await Swal.fire({
    title: `Hapus ${selectedIds.value.length} checkout terpilih?`,
    text: "Checkout yang belum dibatalkan akan otomatis dibatalkan dan stok dikembalikan.",
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#111827",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Ya, hapus semua",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.delete("/dashboard/checkouts/bulk-destroy", {
      data: { ids: selectedIds.value },
      preserveScroll: true,
      onSuccess: () => {
        selectedIds.value = [];
      },
    });
  }
}

async function confirmBulkHardDelete() {
  const result = await Swal.fire({
    title: `Hapus permanen ${selectedIds.value.length} checkout?`,
    text: "Tindakan ini tidak dapat dibatalkan.",
    icon: "error",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#dc2626",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Hapus permanen",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.delete("/dashboard/checkouts/bulk-hard-delete", {
      data: { ids: selectedIds.value },
      preserveScroll: true,
      onSuccess: () => {
        selectedIds.value = [];
      },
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

function formatCount(rawCount) {
  return new Intl.NumberFormat("id-ID").format(Number(rawCount) || 0);
}

function statusBadgeVariant(status) {
  if (status === "delivered" || status === "shipped") return "emerald";
  if (status === "processing") return "amber";
  if (status === "canceled") return "rose";
  return "blue";
}

function paymentBadgeVariant(paymentStatus) {
  if (paymentStatus === "paid") return "emerald";
  if (paymentStatus === "unpaid") return "amber";
  return "default";
}
</script>
