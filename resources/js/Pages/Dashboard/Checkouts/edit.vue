<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-slate-50 text-gray-900 flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 flex flex-col gap-6 md:p-6 lg:p-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-gray-500 md:text-sm">
          <Link
            href="/dashboard/checkouts"
            class="hover:text-gray-900 transition-colors"
          >
            Checkouts
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <Link
            :href="`/dashboard/checkouts/detail/${checkout.id_checkout}`"
            class="hover:text-gray-900 transition-colors font-mono"
          >
            #{{ checkout.checkout_code }}
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <p class="text-gray-700 font-medium">Edit</p>
        </nav>

        <!-- Header -->
        <div
          class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between"
        >
          <div class="flex flex-col gap-1">
            <div class="flex flex-wrap items-center gap-2">
              <h1
                class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl"
              >
                Edit Checkout
              </h1>
              <Badge
                :label="formatLabel(checkout.status)"
                :variant="statusBadgeVariant(checkout.status)"
              />
            </div>
            <p class="text-xs text-gray-500 font-mono md:text-sm">
              #{{ checkout.checkout_code }}
            </p>
          </div>
          <Button
            :href="`/dashboard/checkouts/detail/${checkout.id_checkout}`"
            variant="third"
            size="sm"
            icon="lucide:arrow-left"
            class="w-fit"
          >
            Back to Details
          </Button>
        </div>

        <!-- Cancel warning -->
        <div
          v-if="isSwitchingToCanceled"
          class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 md:text-sm"
        >
          <Icon
            icon="lucide:alert-triangle"
            class="h-4 w-4 shrink-0 mt-0.5 text-amber-600"
          />
          <p>
            Mengubah status menjadi <span class="font-semibold">Canceled</span> akan otomatis mengembalikan stok varian produk. Checkout yang sudah dibatalkan tidak dapat dibuka kembali.
          </p>
        </div>

        <div
          v-if="checkout.status === 'canceled'"
          class="flex items-start gap-3 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 md:text-sm"
        >
          <Icon
            icon="lucide:info"
            class="h-4 w-4 shrink-0 mt-0.5 text-rose-600"
          />
          <p>
            Checkout ini sudah berstatus <span class="font-semibold">Canceled</span> sehingga status tidak dapat dibuka kembali. Anda masih dapat memperbarui status pembayaran atau catatan.
          </p>
        </div>

        <!-- Grid -->
        <form @submit.prevent="submit">
          <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:items-start">
            <!-- Left column -->
            <div class="flex flex-col gap-6 lg:col-span-2">
              <!-- Status & payment -->
              <section
                class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs flex flex-col gap-4 md:p-6"
              >
                <h2 class="text-base font-semibold text-gray-950">
                  Checkout & Payment Status
                </h2>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-gray-800">
                      Checkout Status
                    </label>
                    <div class="relative">
                      <select
                        v-model="form.status"
                        :disabled="checkout.status === 'canceled'"
                        required
                        class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 disabled:bg-gray-100 disabled:text-gray-500"
                        :class="{ 'border-red-500': form.errors.status }"
                      >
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
                        class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                      />
                    </div>
                    <p v-if="form.errors.status" class="text-xs text-red-500">
                      {{ form.errors.status }}
                    </p>
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-gray-800">
                      Payment Status
                    </label>
                    <div class="relative">
                      <select
                        v-model="form.payment_status"
                        required
                        class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                        :class="{ 'border-red-500': form.errors.payment_status }"
                      >
                        <option
                          v-for="paymentStatus in payment_statuses"
                          :key="paymentStatus"
                          :value="paymentStatus"
                        >
                          {{ formatLabel(paymentStatus) }}
                        </option>
                      </select>
                      <Icon
                        icon="lucide:chevron-down"
                        class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                      />
                    </div>
                    <p
                      v-if="form.errors.payment_status"
                      class="text-xs text-red-500"
                    >
                      {{ form.errors.payment_status }}
                    </p>
                  </div>

                  <div class="flex flex-col gap-1.5 md:col-span-2">
                    <label class="text-sm font-medium text-gray-800">
                      Notes
                    </label>
                    <textarea
                      v-model="form.notes"
                      rows="3"
                      placeholder="Tambahkan catatan internal atau pengiriman..."
                      class="resize-none w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                      :class="{ 'border-red-500': form.errors.notes }"
                    />
                    <p v-if="form.errors.notes" class="text-xs text-red-500">
                      {{ form.errors.notes }}
                    </p>
                  </div>
                </div>
              </section>

              <!-- Shipping details (admin only) -->
              <section
                v-if="is_admin"
                class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs flex flex-col gap-4 md:p-6"
              >
                <h2 class="text-base font-semibold text-gray-950">
                  Recipient & Shipping Details
                </h2>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-gray-800">
                      Recipient Name
                    </label>
                    <input
                      v-model="form.recipient_name"
                      type="text"
                      required
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                      :class="{ 'border-red-500': form.errors.recipient_name }"
                    />
                    <p
                      v-if="form.errors.recipient_name"
                      class="text-xs text-red-500"
                    >
                      {{ form.errors.recipient_name }}
                    </p>
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-gray-800">
                      Phone
                    </label>
                    <input
                      v-model="form.recipient_phone"
                      type="text"
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                    />
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-gray-800">
                      Email
                    </label>
                    <input
                      v-model="form.recipient_email"
                      type="email"
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                    />
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-gray-800">
                      Shipping Method
                    </label>
                    <div class="relative">
                      <select
                        v-model="form.shipping_method"
                        class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                      >
                        <option
                          v-for="method in shipping_methods"
                          :key="method.id"
                          :value="method.id"
                        >
                          {{ method.name }} ({{
                            method.price === 0
                              ? "Free"
                              : formatCurrency(method.price)
                          }})
                        </option>
                      </select>
                      <Icon
                        icon="lucide:chevron-down"
                        class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                      />
                    </div>
                  </div>

                  <div class="flex flex-col gap-1.5 md:col-span-2">
                    <label class="text-sm font-medium text-gray-800">
                      Shipping Address
                    </label>
                    <textarea
                      v-model="form.shipping_address"
                      rows="3"
                      required
                      class="resize-none w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                      :class="{ 'border-red-500': form.errors.shipping_address }"
                    />
                    <p
                      v-if="form.errors.shipping_address"
                      class="text-xs text-red-500"
                    >
                      {{ form.errors.shipping_address }}
                    </p>
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-gray-800">
                      ZIP Code
                    </label>
                    <input
                      v-model="form.shipping_zip_code"
                      type="text"
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                    />
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-gray-800">
                      Label
                    </label>
                    <input
                      v-model="form.shipping_label"
                      type="text"
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                    />
                  </div>
                </div>
              </section>

              <!-- Actions -->
              <div
                class="flex flex-col gap-3 md:flex-row md:justify-end md:items-center"
              >
                <Button
                  :href="`/dashboard/checkouts/detail/${checkout.id_checkout}`"
                  variant="third"
                  size="md"
                  :disabled="form.processing"
                  class="w-full md:w-auto"
                >
                  Cancel
                </Button>
                <Button
                  type="submit"
                  variant="second"
                  size="md"
                  :loading="form.processing"
                  class="w-full md:w-auto"
                >
                  Save Changes
                </Button>
              </div>
            </div>

            <!-- Right column: items summary -->
            <aside
              class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs flex flex-col gap-4"
            >
              <h2 class="text-base font-semibold text-gray-950">
                Items ({{ scoped_summary.lines_count }})
              </h2>

              <div class="divide-y divide-gray-100">
                <div
                  v-for="item in checkout.items"
                  :key="item.id_checkout_item"
                  class="flex items-center justify-between gap-3 py-3 text-sm"
                >
                  <div class="min-w-0">
                    <p class="font-medium text-gray-950 truncate">
                      {{ item.product_name }}
                    </p>
                    <p class="text-xs text-gray-500">
                      Qty: {{ item.qty }}
                      <span v-if="item.size"> · {{ item.size }}</span>
                    </p>
                  </div>
                  <span class="shrink-0 font-medium text-gray-900">
                    {{ formatCurrency(item.subtotal) }}
                  </span>
                </div>
              </div>

              <div class="pt-3 border-t border-gray-200 flex items-center justify-between text-sm">
                <span class="font-bold text-gray-950">
                  {{ is_admin ? "Estimated Total" : "Store Subtotal" }}
                </span>
                <span class="text-base font-bold text-gray-950">
                  {{ formatCurrency(previewTotal) }}
                </span>
              </div>
            </aside>
          </div>
        </form>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { computed } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";
import Badge from "../../Components/badge.vue";
import { formatCurrency } from "../../../formatCurrency.js";

// Props
const props = defineProps({
  checkout: {
    type: Object,
    required: true,
  },
  scoped_summary: {
    type: Object,
    default: () => ({}),
  },
  shipping_methods: {
    type: Array,
    default: () => [],
  },
  payment_statuses: {
    type: Array,
    default: () => ["unpaid", "paid", "refunded"],
  },
  checkout_statuses: {
    type: Array,
    default: () => ["new", "processing", "shipped", "delivered", "canceled"],
  },
  is_admin: {
    type: Boolean,
    default: false,
  },
});

// Form
const form = useForm({
  status: props.checkout?.status ?? "new",
  payment_status: props.checkout?.payment_status ?? "unpaid",
  notes: props.checkout?.notes ?? "",
  recipient_name: props.checkout?.recipient_name ?? "",
  recipient_phone: props.checkout?.recipient_phone ?? "",
  recipient_email: props.checkout?.recipient_email ?? "",
  shipping_address: props.checkout?.shipping_address ?? "",
  shipping_zip_code: props.checkout?.shipping_zip_code ?? "",
  shipping_label: props.checkout?.shipping_label ?? "",
  shipping_method: props.checkout?.shipping_method ?? "regular",
});

// Computed
const isSwitchingToCanceled = computed(
  () => props.checkout?.status !== "canceled" && form.status === "canceled",
);

const previewTotal = computed(() => {
  if (!props.is_admin) {
    return Number(props.scoped_summary?.final_subtotal ?? 0);
  }
  const method = props.shipping_methods.find(
    (item) => item.id === form.shipping_method,
  );
  const nextShipping = Number(method?.price ?? props.checkout?.shipping_cost ?? 0);
  return Math.max(
    0,
    Number(props.checkout?.subtotal ?? 0) -
      Number(props.checkout?.product_discount_total ?? 0) -
      Number(props.checkout?.voucher_discount_total ?? 0) +
      nextShipping,
  );
});

// Formatters
function formatLabel(rawValue) {
  if (!rawValue) return "-";
  return String(rawValue)
    .replace(/_/g, " ")
    .replace(/\b\w/g, (char) => char.toUpperCase());
}

function statusBadgeVariant(status) {
  if (status === "delivered" || status === "shipped") return "emerald";
  if (status === "processing") return "amber";
  if (status === "canceled") return "rose";
  return "blue";
}

// Submit
function submit() {
  form.put(`/dashboard/checkouts/update/${props.checkout?.id_checkout}`);
}
</script>
