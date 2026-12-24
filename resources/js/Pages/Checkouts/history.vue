<template>
  <StorefrontLayout>
    <div class="min-h-screen bg-slate-50 font-sans">
      <main class="max-w-7xl mx-auto px-4 py-6 flex flex-col gap-6 md:px-6 md:py-8 lg:px-8 lg:py-10">
        <!-- Breadcrumb -->
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-gray-500 md:text-sm">
          <Link href="/" class="hover:text-gray-950 transition-colors">
            Home
          </Link>
          <span class="text-gray-400">/</span>
          <span class="font-medium text-gray-950">Checkout History</span>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
          <div class="flex flex-col gap-1">
            <h1 class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl">
              Checkout History
            </h1>
            <p class="text-xs text-gray-500 md:text-sm">
              Track, manage, and review your past checkouts
            </p>
          </div>

          <!-- Search & sort -->
          <div class="flex flex-col gap-3 md:flex-row md:items-center">
            <div class="relative w-full md:w-72">
              <Icon
                icon="lucide:search"
                class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
              />
              <input
                v-model="filterState.search"
                type="text"
                placeholder="Search by checkout code or product..."
                class="w-full rounded-lg border border-gray-300 bg-white pl-9 pr-4 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-950 focus:outline-none focus:ring-1 focus:ring-gray-950 transition-colors"
                @input="handleSearchInput"
              />
            </div>

            <div class="relative">
              <select
                v-model="filterState.sort"
                aria-label="Sort checkouts"
                class="w-full appearance-none rounded-lg border border-gray-300 bg-white pl-3.5 pr-9 py-2 text-sm font-medium text-gray-900 focus:border-gray-950 focus:outline-none focus:ring-1 focus:ring-gray-950 transition-colors cursor-pointer md:w-44"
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
          </div>
        </div>

        <!-- Flash messages -->
        <div
          v-if="flashSuccess"
          class="flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
        >
          <Icon icon="lucide:check-circle-2" class="h-4 w-4 shrink-0 mt-0.5 text-emerald-600" />
          <span>{{ flashSuccess }}</span>
        </div>

        <div
          v-if="flashError"
          class="flex items-start gap-2.5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
        >
          <Icon icon="lucide:alert-circle" class="h-4 w-4 shrink-0 mt-0.5 text-rose-600" />
          <span>{{ flashError }}</span>
        </div>

        <!-- Status pills -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1">
          <button
            v-for="pill in statusPills"
            :key="pill.value"
            type="button"
            class="whitespace-nowrap rounded-full px-4 py-2 text-xs font-medium transition-colors cursor-pointer md:text-sm"
            :class="
              filterState.status === pill.value
                ? 'bg-gray-950 text-white'
                : 'border border-gray-300 bg-white text-gray-600 hover:border-gray-950 hover:text-gray-950'
            "
            @click="selectStatus(pill.value)"
          >
            {{ pill.label }} ({{ formatCount(status_counts?.[pill.value] ?? 0) }})
          </button>
        </div>

        <!-- Empty state -->
        <div
          v-if="checkouts.data.length === 0"
          class="rounded-xl border border-gray-200 bg-white px-6 py-16 text-center shadow-xs"
        >
          <Icon icon="lucide:shopping-bag" class="mx-auto h-10 w-10 text-gray-300" />
          <p class="mt-3 text-base font-semibold text-gray-950">
            No checkouts found
          </p>
          <p class="mt-1 text-xs text-gray-500 md:text-sm">
            {{ hasActiveFilters ? "Try changing your search keyword or status filter." : "You haven't completed any checkout yet." }}
          </p>
          <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
            <button
              v-if="hasActiveFilters"
              type="button"
              class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-900 hover:border-gray-950 transition-colors cursor-pointer"
              @click="resetFilters"
            >
              Reset Filter
            </button>
            <Link
              href="/"
              class="inline-flex items-center justify-center rounded-lg bg-gray-950 px-5 py-2 text-sm font-medium text-white hover:bg-gray-800 transition-colors"
            >
              Start Shopping
            </Link>
          </div>
        </div>

        <!-- Checkout cards -->
        <div v-else class="flex flex-col gap-5">
          <article
            v-for="checkoutItem in checkouts.data"
            :key="checkoutItem.id_checkout"
            class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-6"
          >
            <!-- Card header -->
            <div class="flex flex-col gap-3 pb-4 border-b border-gray-100 md:flex-row md:items-center md:justify-between">
              <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-xs text-gray-500 md:text-sm">
                <span class="rounded bg-gray-100 px-2.5 py-1 font-mono text-xs font-semibold text-gray-950">
                  #{{ checkoutItem.checkout_code }}
                </span>
                <span>Placed on {{ formatDate(checkoutItem.created_at) }}</span>
                <span class="hidden text-gray-300 md:inline">|</span>
                <span>
                  Shipping:
                  <span class="font-medium text-gray-950">{{ formatLabel(checkoutItem.shipping_method) }}</span>
                </span>
                <span class="hidden text-gray-300 md:inline">|</span>
                <span>
                  Payment:
                  <span class="font-medium text-gray-950">{{ formatLabel(checkoutItem.payment_status) }}</span>
                </span>
              </div>

              <span
                class="w-fit inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium"
                :class="statusBadgeClass(checkoutItem.status)"
              >
                <span class="h-1.5 w-1.5 rounded-full" :class="statusDotClass(checkoutItem.status)" />
                <span>{{ formatLabel(checkoutItem.status) }}</span>
              </span>
            </div>

            <!-- Items -->
            <div class="divide-y divide-gray-100">
              <div
                v-for="item in checkoutItem.items"
                :key="item.id_checkout_item"
                class="flex flex-col gap-3 py-4 md:flex-row md:items-center md:justify-between md:py-5"
              >
                <div class="flex items-start gap-3 min-w-0 md:items-center md:gap-4">
                  <div class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border border-gray-200 bg-gray-50 md:h-20 md:w-20">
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
                    <h2 class="text-sm font-semibold text-gray-950 truncate md:text-base">
                      {{ item.product_name }}
                    </h2>
                    <p class="text-xs text-gray-500 md:text-sm">
                      <span v-if="item.color">Color: {{ item.color }} · </span>
                      <span v-if="item.size">Size: {{ item.size }} · </span>
                      <span v-if="!item.color && !item.size && item.variant_name">{{ item.variant_name }} · </span>
                      <span>Qty: {{ item.qty }}</span>
                    </p>
                  </div>
                </div>

                <div class="flex items-center gap-2 shrink-0 md:justify-end">
                  <span
                    v-if="item.discount_unit > 0 && item.price_unit > 0"
                    class="rounded bg-rose-600 px-2 py-0.5 text-xs font-semibold text-white"
                  >
                    -{{ Math.round((item.discount_unit / item.price_unit) * 100) }}%
                  </span>
                  <span
                    v-if="item.discount_unit > 0"
                    class="text-xs text-gray-400 line-through md:text-sm"
                  >
                    {{ formatCurrency(item.price_unit * item.qty) }}
                  </span>
                  <span class="text-sm font-semibold text-gray-950 md:text-base">
                    {{ formatCurrency(item.subtotal) }}
                  </span>
                </div>
              </div>
            </div>

            <div v-if="checkoutItem.items_count > checkoutItem.items.length" class="pb-3">
              <Link
                :href="`/checkout/history/${checkoutItem.id_checkout}`"
                class="text-xs font-medium text-gray-600 underline hover:text-gray-950"
              >
                +{{ checkoutItem.items_count - checkoutItem.items.length }} more item(s)
              </Link>
            </div>

            <!-- Card footer -->
            <div class="flex flex-col gap-4 pt-4 border-t border-gray-100 md:flex-row md:items-center md:justify-between">
              <div class="flex flex-wrap items-baseline gap-2 text-xs text-gray-500 md:text-sm">
                <span>Total</span>
                <span class="text-base font-bold text-gray-950 md:text-lg">
                  {{ formatCurrency(checkoutItem.total_price) }}
                </span>
                <span v-if="checkoutItem.shipping_cost > 0" class="text-xs text-gray-400">
                  (incl. {{ formatCurrency(checkoutItem.shipping_cost) }} shipping)
                </span>
              </div>

              <div class="flex flex-wrap items-center gap-2 md:gap-3">
                <Link
                  :href="`/checkout/history/${checkoutItem.id_checkout}`"
                  class="px-4 py-2 rounded-lg text-xs font-medium text-gray-600 hover:bg-gray-100 hover:text-gray-950 transition-colors md:text-sm"
                >
                  View Details
                </Link>

                <button
                  v-if="checkoutItem.status === 'new'"
                  type="button"
                  :disabled="busyCheckoutId === checkoutItem.id_checkout"
                  class="px-4 py-2 rounded-lg border border-rose-300 text-xs font-medium text-rose-700 hover:bg-rose-50 transition-colors cursor-pointer disabled:opacity-50 md:text-sm"
                  @click="confirmCancel(checkoutItem)"
                >
                  Cancel Checkout
                </button>

                <button
                  v-if="checkoutItem.status === 'shipped'"
                  type="button"
                  :disabled="busyCheckoutId === checkoutItem.id_checkout"
                  class="px-4 py-2 rounded-lg bg-gray-950 text-xs font-medium text-white hover:bg-gray-800 transition-colors cursor-pointer disabled:opacity-50 md:text-sm"
                  @click="confirmDelivery(checkoutItem)"
                >
                  Confirm Delivery
                </button>

                <button
                  v-if="checkoutItem.status === 'delivered' || checkoutItem.status === 'canceled'"
                  type="button"
                  :disabled="busyCheckoutId === checkoutItem.id_checkout"
                  class="px-4 py-2 rounded-lg border border-gray-300 text-xs font-medium text-gray-950 hover:border-gray-950 transition-colors cursor-pointer disabled:opacity-50 md:text-sm"
                  @click="handleBuyAgain(checkoutItem)"
                >
                  Buy Again
                </button>
              </div>
            </div>
          </article>
        </div>

        <!-- Pagination -->
        <div
          v-if="checkouts.total > 0"
          class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-white px-4 py-3 shadow-xs md:flex-row md:items-center md:justify-between"
        >
          <div class="text-xs text-gray-600 md:text-sm">
            Showing
            <span class="font-semibold text-gray-950">{{ checkouts.from ?? 0 }}</span>–<span class="font-semibold text-gray-950">{{ checkouts.to ?? 0 }}</span>
            of
            <span class="font-semibold text-gray-950">{{ formatCount(checkouts.total) }}</span>
            checkouts
          </div>

          <div class="flex items-center gap-2">
            <button
              type="button"
              :disabled="checkouts.current_page <= 1"
              class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:border-gray-950 hover:text-gray-950 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer md:text-sm"
              @click="applyFilters(checkouts.current_page - 1)"
            >
              Previous
            </button>
            <span class="px-2 text-xs font-medium text-gray-700 md:text-sm">
              Page {{ checkouts.current_page }} / {{ checkouts.last_page }}
            </span>
            <button
              type="button"
              :disabled="checkouts.current_page >= checkouts.last_page"
              class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 hover:border-gray-950 hover:text-gray-950 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer md:text-sm"
              @click="applyFilters(checkouts.current_page + 1)"
            >
              Next
            </button>
          </div>
        </div>
      </main>
    </div>
  </StorefrontLayout>
</template>

<script setup>
import { ref, reactive, computed } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import StorefrontLayout from "../Layouts/dashboard.vue";
import { formatCurrency } from "../../formatCurrency.js";
import { resolveImageUrl } from "../../resolveImageUrl.js";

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
  filters: {
    type: Object,
    default: () => ({}),
  },
});

// Flash
const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? "");
const flashError = computed(() => page.props.flash?.error ?? "");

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
  sort: props.filters?.sort ?? "newest",
  per_page: Number(props.filters?.per_page ?? 10),
});

const busyCheckoutId = ref(null);
let searchTimer = null;

const hasActiveFilters = computed(() =>
  Boolean(filterState.search.trim() || filterState.status !== "all"),
);

// Navigation
function buildQueryParams(pageNumber) {
  const params = {
    page: pageNumber,
    sort: filterState.sort,
    per_page: filterState.per_page,
  };
  if (filterState.search.trim()) params.search = filterState.search.trim();
  if (filterState.status && filterState.status !== "all") {
    params.status = filterState.status;
  }
  return params;
}

function applyFilters(pageNumber = 1) {
  router.get("/checkout/history", buildQueryParams(pageNumber), {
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
  filterState.sort = "newest";
  applyFilters(1);
}

// Actions
async function confirmDelivery(checkoutItem) {
  const result = await Swal.fire({
    title: "Confirm Delivery?",
    text: `Mark checkout #${checkoutItem.checkout_code} as delivered?`,
    icon: "question",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#111827",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Yes, received",
    cancelButtonText: "Cancel",
  });

  if (!result.isConfirmed) return;

  busyCheckoutId.value = checkoutItem.id_checkout;
  router.put(
    `/checkout/history/${checkoutItem.id_checkout}/confirm-delivery`,
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        busyCheckoutId.value = null;
      },
    },
  );
}

async function confirmCancel(checkoutItem) {
  const result = await Swal.fire({
    title: "Cancel Checkout?",
    text: `Checkout #${checkoutItem.checkout_code} will be canceled and item stock will be restored.`,
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#dc2626",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Yes, cancel",
    cancelButtonText: "Keep",
  });

  if (!result.isConfirmed) return;

  busyCheckoutId.value = checkoutItem.id_checkout;
  router.put(
    `/checkout/history/${checkoutItem.id_checkout}/cancel`,
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        busyCheckoutId.value = null;
      },
    },
  );
}

function handleBuyAgain(checkoutItem) {
  busyCheckoutId.value = checkoutItem.id_checkout;
  router.post(
    `/checkout/history/${checkoutItem.id_checkout}/buy-again`,
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        busyCheckoutId.value = null;
      },
    },
  );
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

function statusBadgeClass(status) {
  if (status === "delivered") return "bg-emerald-50 text-emerald-700 border-emerald-200";
  if (status === "shipped") return "bg-sky-50 text-sky-700 border-sky-200";
  if (status === "processing") return "bg-amber-50 text-amber-700 border-amber-200";
  if (status === "canceled") return "bg-rose-50 text-rose-700 border-rose-200";
  return "bg-gray-100 text-gray-700 border-gray-200";
}

function statusDotClass(status) {
  if (status === "delivered") return "bg-emerald-500";
  if (status === "shipped") return "bg-sky-500";
  if (status === "processing") return "bg-amber-500";
  if (status === "canceled") return "bg-rose-500";
  return "bg-gray-500";
}
</script>
