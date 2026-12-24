<template>
  <StorefrontLayout>
    <div class="min-h-screen bg-slate-50 font-sans">
      <main
        class="max-w-7xl mx-auto px-4 py-6 flex flex-col gap-6 md:px-6 md:py-8 lg:px-8 lg:py-10"
      >
        <!-- Breadcrumb -->
        <nav
          aria-label="Breadcrumb"
          class="flex flex-wrap items-center gap-2 text-xs text-gray-500 md:text-sm"
        >
          <Link href="/" class="hover:text-gray-950 transition-colors">
            Home
          </Link>
          <span class="text-gray-400">/</span>
          <Link
            href="/checkout/history"
            class="hover:text-gray-950 transition-colors"
          >
            Checkout History
          </Link>
          <span class="text-gray-400">/</span>
          <span class="font-mono font-medium text-gray-950"
            >#{{ checkout.checkout_code }}</span
          >
        </nav>

        <!-- Header -->
        <div
          class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
          <div class="flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2.5">
              <h1
                class="font-mono text-2xl font-bold tracking-tight text-gray-950 md:text-3xl"
              >
                #{{ checkout.checkout_code }}
              </h1>
              <span
                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium"
                :class="statusBadgeClass(checkout.status)"
              >
                <span
                  class="h-1.5 w-1.5 rounded-full"
                  :class="statusDotClass(checkout.status)"
                />
                <span>{{ formatLabel(checkout.status) }}</span>
              </span>
            </div>
            <p class="text-xs text-gray-500 md:text-sm">
              Placed on {{ formatDateTime(checkout.created_at) }} · Payment:
              {{ formatLabel(checkout.payment_status) }}
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <Link
              href="/checkout/history"
              class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-xs font-medium text-gray-700 hover:border-gray-950 hover:text-gray-950 transition-colors md:text-sm"
            >
              <Icon icon="lucide:arrow-left" class="h-4 w-4" />
              <span>Back</span>
            </Link>

            <button
              v-if="checkout.status === 'new'"
              type="button"
              :disabled="isBusy"
              class="rounded-lg border border-rose-300 bg-white px-4 py-2 text-xs font-medium text-rose-700 hover:bg-rose-50 transition-colors cursor-pointer disabled:opacity-50 md:text-sm"
              @click="confirmCancel"
            >
              Cancel Checkout
            </button>

            <button
              v-if="checkout.status === 'shipped'"
              type="button"
              :disabled="isBusy"
              class="rounded-lg bg-gray-950 px-4 py-2 text-xs font-medium text-white hover:bg-gray-800 transition-colors cursor-pointer disabled:opacity-50 md:text-sm"
              @click="confirmDelivery"
            >
              Confirm Delivery
            </button>

            <button
              v-if="
                checkout.status === 'delivered' ||
                checkout.status === 'canceled'
              "
              type="button"
              :disabled="isBusy"
              class="rounded-lg bg-gray-950 px-4 py-2 text-xs font-medium text-white hover:bg-gray-800 transition-colors cursor-pointer disabled:opacity-50 md:text-sm"
              @click="handleBuyAgain"
            >
              Buy Again
            </button>
          </div>
        </div>

        <!-- Flash messages -->
        <div
          v-if="flashSuccess"
          class="flex items-start gap-2.5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
        >
          <Icon
            icon="lucide:check-circle-2"
            class="h-4 w-4 shrink-0 mt-0.5 text-emerald-600"
          />
          <span>{{ flashSuccess }}</span>
        </div>

        <div
          v-if="flashError"
          class="flex items-start gap-2.5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
        >
          <Icon
            icon="lucide:alert-circle"
            class="h-4 w-4 shrink-0 mt-0.5 text-rose-600"
          />
          <span>{{ flashError }}</span>
        </div>

        <!-- Content grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:items-start">
          <!-- Left column -->
          <div class="flex flex-col gap-6 lg:col-span-2">
            <!-- Items card -->
            <section
              class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-6"
            >
              <div
                class="flex items-center justify-between pb-4 border-b border-gray-100"
              >
                <h2 class="text-base font-semibold text-gray-950">
                  Items ({{ checkout.items?.length ?? 0 }})
                </h2>
                <span class="text-xs text-gray-500">
                  {{ totalUnits }} unit
                </span>
              </div>

              <div class="divide-y divide-gray-100">
                <div
                  v-for="item in checkout.items"
                  :key="item.id_checkout_item"
                  class="flex flex-col gap-3 py-4 md:flex-row md:items-center md:justify-between"
                >
                  <div
                    class="flex items-start gap-3 min-w-0 md:items-center md:gap-4"
                  >
                    <div
                      class="h-16 w-16 shrink-0 overflow-hidden rounded-lg border border-gray-200 bg-gray-50 md:h-20 md:w-20"
                    >
                      <img
                        v-if="resolveImageUrl(item.image_path)"
                        :src="resolveImageUrl(item.image_path)"
                        :alt="item.product_name"
                        class="h-full w-full object-cover"
                      />
                      <div
                        v-else
                        class="flex h-full w-full items-center justify-center text-gray-300"
                      >
                        <Icon icon="lucide:image-off" class="h-5 w-5" />
                      </div>
                    </div>

                    <div class="flex flex-col gap-1 min-w-0">
                      <p
                        class="text-sm font-semibold text-gray-950 md:text-base"
                      >
                        {{ item.product_name }}
                      </p>
                      <p class="text-xs text-gray-500">
                        <span v-if="item.variant_name">{{
                          item.variant_name
                        }}</span>
                        <span v-if="item.color"> · {{ item.color }}</span>
                        <span v-if="item.size"> · {{ item.size }}</span>
                      </p>
                      <p class="text-xs text-gray-400">
                        <span>Qty: {{ item.qty }}</span>
                        <span v-if="item.store?.name">
                          · {{ item.store.name }}</span
                        >
                      </p>
                    </div>
                  </div>

                  <div
                    class="flex items-center gap-2 shrink-0 md:flex-col md:items-end md:gap-0.5"
                  >
                    <div class="flex items-center gap-2 text-xs">
                      <span
                        v-if="item.discount_unit > 0 && item.price_unit > 0"
                        class="rounded bg-rose-600 px-1.5 py-0.5 font-semibold text-white"
                      >
                        -{{
                          Math.round(
                            (item.discount_unit / item.price_unit) * 100,
                          )
                        }}%
                      </span>
                      <span
                        v-if="item.discount_unit > 0"
                        class="text-gray-400 line-through"
                      >
                        {{ formatCurrency(item.price_unit) }}
                      </span>
                      <span class="text-gray-600">
                        {{ formatCurrency(item.final_price_unit) }} ×
                        {{ item.qty }}
                      </span>
                    </div>
                    <p class="text-sm font-semibold text-gray-950 md:text-base">
                      {{ formatCurrency(item.subtotal) }}
                    </p>
                  </div>
                </div>
              </div>
            </section>

            <!-- Applied vouchers -->
            <section
              v-if="checkout.checkout_vouchers?.length > 0"
              class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-6"
            >
              <h2
                class="text-base font-semibold text-gray-950 pb-3 border-b border-gray-100"
              >
                Applied Vouchers
              </h2>
              <div class="divide-y divide-gray-100">
                <div
                  v-for="voucherItem in checkout.checkout_vouchers"
                  :key="voucherItem.id_checkout_voucher"
                  class="flex items-center justify-between py-3 text-sm"
                >
                  <span
                    class="rounded bg-gray-100 px-2.5 py-1 font-mono text-xs font-semibold text-gray-900"
                  >
                    {{ voucherItem.code }}
                  </span>
                  <span class="font-medium text-emerald-600">
                    -{{ formatCurrency(voucherItem.discount_amount) }}
                  </span>
                </div>
              </div>
            </section>

            <!-- Notes -->
            <section
              v-if="checkout.notes"
              class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-6"
            >
              <h2 class="text-base font-semibold text-gray-950">Notes</h2>
              <p class="mt-2 text-sm text-gray-600 whitespace-pre-line">
                {{ checkout.notes }}
              </p>
            </section>
          </div>

          <!-- Right column -->
          <div class="flex flex-col gap-6">
            <!-- Shipping & payment info -->
            <section
              class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs flex flex-col gap-4"
            >
              <h2 class="text-base font-semibold text-gray-950">
                Shipping & Payment
              </h2>

              <div class="flex flex-col gap-1 text-sm">
                <p class="font-semibold text-gray-950">
                  {{ checkout.recipient_name }}
                </p>
                <p v-if="checkout.recipient_phone" class="text-gray-600">
                  {{ checkout.recipient_phone }}
                </p>
                <p v-if="checkout.recipient_email" class="text-gray-600">
                  {{ checkout.recipient_email }}
                </p>
              </div>

              <div class="pt-3 border-t border-gray-100 text-sm">
                <p
                  class="text-xs font-medium uppercase tracking-wide text-gray-500"
                >
                  Delivery Address
                </p>
                <p class="mt-1 text-gray-700 leading-relaxed">
                  {{ checkout.shipping_address }}
                </p>
                <p class="mt-1 text-xs text-gray-500">
                  <span v-if="checkout.shipping_label"
                    >{{ checkout.shipping_label }} ·
                  </span>
                  ZIP: {{ checkout.shipping_zip_code || "-" }}
                </p>
              </div>

              <div
                class="pt-3 border-t border-gray-100 grid grid-cols-2 gap-3 text-sm"
              >
                <div>
                  <p class="text-xs text-gray-500">Shipping Method</p>
                  <p class="font-medium text-gray-950">
                    {{ formatLabel(checkout.shipping_method) }}
                  </p>
                </div>
                <div>
                  <p class="text-xs text-gray-500">Payment Method</p>
                  <p class="font-medium text-gray-950">
                    {{ formatLabel(checkout.payment_method) }}
                  </p>
                </div>
              </div>
            </section>

            <!-- Summary -->
            <section
              class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs flex flex-col gap-3"
            >
              <h2 class="text-base font-semibold text-gray-950">
                Payment Summary
              </h2>

              <div class="flex flex-col gap-2 text-sm">
                <div class="flex items-center justify-between text-gray-600">
                  <span>Subtotal</span>
                  <span class="font-medium text-gray-950">
                    {{ formatCurrency(checkout.subtotal) }}
                  </span>
                </div>

                <div
                  v-if="checkout.product_discount_total > 0"
                  class="flex items-center justify-between text-emerald-600"
                >
                  <span>Product Discount</span>
                  <span class="font-medium">
                    -{{ formatCurrency(checkout.product_discount_total) }}
                  </span>
                </div>

                <div
                  v-if="checkout.voucher_discount_total > 0"
                  class="flex items-center justify-between text-emerald-600"
                >
                  <span>Voucher Discount</span>
                  <span class="font-medium">
                    -{{ formatCurrency(checkout.voucher_discount_total) }}
                  </span>
                </div>

                <div class="flex items-center justify-between text-gray-600">
                  <span>Shipping</span>
                  <span class="font-medium text-gray-950">
                    {{
                      checkout.shipping_cost === 0
                        ? "Free"
                        : formatCurrency(checkout.shipping_cost)
                    }}
                  </span>
                </div>

                <div
                  class="mt-2 pt-3 border-t border-gray-200 flex items-center justify-between"
                >
                  <span class="font-bold text-gray-950">Total</span>
                  <span class="text-lg font-bold text-gray-950">
                    {{ formatCurrency(checkout.total_price) }}
                  </span>
                </div>
              </div>
            </section>
          </div>
        </div>
      </main>
    </div>
  </StorefrontLayout>
</template>

<script setup>
import { ref, computed } from "vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import StorefrontLayout from "../Layouts/dashboard.vue";
import { formatCurrency } from "../../formatCurrency.js";
import { resolveImageUrl } from "../../resolveImageUrl.js";

// Props
const props = defineProps({
  checkout: {
    type: Object,
    required: true,
  },
});

// State
const page = usePage();
const flashSuccess = computed(() => page.props.flash?.success ?? "");
const flashError = computed(() => page.props.flash?.error ?? "");
const isBusy = ref(false);

const totalUnits = computed(() =>
  (props.checkout?.items ?? []).reduce(
    (sum, item) => sum + (Number(item.qty) || 0),
    0,
  ),
);

// Actions
async function confirmDelivery() {
  const result = await Swal.fire({
    title: "Confirm Delivery?",
    text: `Mark checkout #${props.checkout.checkout_code} as delivered?`,
    icon: "question",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#111827",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Yes, received",
    cancelButtonText: "Cancel",
  });

  if (!result.isConfirmed) return;

  isBusy.value = true;
  router.put(
    `/checkout/history/${props.checkout.id_checkout}/confirm-delivery`,
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        isBusy.value = false;
      },
    },
  );
}

async function confirmCancel() {
  const result = await Swal.fire({
    title: "Cancel Checkout?",
    text: `Checkout #${props.checkout.checkout_code} will be canceled and item stock will be restored.`,
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#dc2626",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Yes, cancel",
    cancelButtonText: "Keep",
  });

  if (!result.isConfirmed) return;

  isBusy.value = true;
  router.put(
    `/checkout/history/${props.checkout.id_checkout}/cancel`,
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        isBusy.value = false;
      },
    },
  );
}

function handleBuyAgain() {
  isBusy.value = true;
  router.post(
    `/checkout/history/${props.checkout.id_checkout}/buy-again`,
    {},
    {
      preserveScroll: true,
      onFinish: () => {
        isBusy.value = false;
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

function formatDateTime(rawDate) {
  if (!rawDate) return "-";
  const dateObj = new Date(rawDate);
  if (Number.isNaN(dateObj.getTime())) return rawDate;
  return new Intl.DateTimeFormat("en-US", {
    month: "short",
    day: "2-digit",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  }).format(dateObj);
}

function statusBadgeClass(status) {
  if (status === "delivered")
    return "bg-emerald-50 text-emerald-700 border-emerald-200";
  if (status === "shipped") return "bg-sky-50 text-sky-700 border-sky-200";
  if (status === "processing")
    return "bg-amber-50 text-amber-700 border-amber-200";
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
