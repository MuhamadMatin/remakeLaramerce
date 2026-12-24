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
          <p class="text-gray-700 font-medium font-mono">
            #{{ checkout.checkout_code }}
          </p>
        </nav>

        <!-- Header -->
        <div
          class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
          <div class="flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2">
              <h1
                class="text-2xl font-bold tracking-tight text-gray-950 font-mono md:text-3xl"
              >
                #{{ checkout.checkout_code }}
              </h1>
              <Badge
                :label="formatLabel(checkout.payment_status)"
                :variant="paymentBadgeVariant(checkout.payment_status)"
              />
              <Badge
                :label="formatLabel(checkout.status)"
                :variant="statusBadgeVariant(checkout.status)"
              />
            </div>
            <p class="text-xs text-gray-500 md:text-sm">
              Dipesan pada {{ formatDateTime(checkout.created_at) }} · Sumber: {{ formatLabel(checkout.source) }}
            </p>
          </div>

          <div class="flex flex-wrap items-center justify-end gap-2">
            <Button
              href="/dashboard/checkouts"
              variant="third"
              size="md"
              icon="lucide:arrow-left"
            >
              Back
            </Button>
            <Button
              v-if="can('checkouts.update') && !checkout.deleted_at"
              :href="`/dashboard/checkouts/edit/${checkout.id_checkout}`"
              variant="second"
              size="md"
              icon="lucide:pencil"
            >
              Edit Checkout
            </Button>
            <Button
              v-if="is_admin && !checkout.deleted_at"
              type="button"
              variant="third"
              size="md"
              icon="lucide:trash-2"
              @click="confirmDelete"
            >
              Delete
            </Button>
          </div>
        </div>

        <!-- Content grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:items-start">
          <!-- Left column -->
          <div class="flex flex-col gap-6 lg:col-span-2">
            <!-- Items card -->
            <section
              class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-6"
            >
              <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                <h2 class="text-base font-semibold text-gray-950">
                  Checkout Items ({{ scoped_summary.lines_count }})
                </h2>
                <span class="text-xs text-gray-500">
                  {{ scoped_summary.qty_total }} unit
                  <span v-if="!is_admin"> · Toko Anda</span>
                </span>
              </div>

              <div class="divide-y divide-gray-100">
                <div
                  v-for="item in checkout.items"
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
                      />
                      <div
                        v-else
                        class="flex h-full w-full items-center justify-center text-gray-300"
                      >
                        <Icon icon="lucide:image-off" class="h-5 w-5" />
                      </div>
                    </div>

                    <div class="flex flex-col gap-1 min-w-0">
                      <p class="text-sm font-semibold text-gray-950">
                        {{ item.product_name }}
                      </p>
                      <p class="text-xs text-gray-500">
                        <span v-if="item.variant_name">{{ item.variant_name }}</span>
                        <span v-if="item.color"> · {{ item.color }}</span>
                        <span v-if="item.size"> · {{ item.size }}</span>
                      </p>
                      <p class="text-xs text-gray-400">
                        <span v-if="item.sku">SKU: {{ item.sku }} · </span>
                        <span>Qty: {{ item.qty }}</span>
                        <span v-if="is_admin && item.store?.name"> · {{ item.store.name }}</span>
                      </p>
                    </div>
                  </div>

                  <div class="flex items-center gap-2 shrink-0 md:flex-col md:items-end md:gap-0.5">
                    <div class="flex items-center gap-2 text-xs">
                      <span
                        v-if="item.discount_unit > 0 && item.price_unit > 0"
                        class="rounded bg-rose-600 px-1.5 py-0.5 font-semibold text-white"
                      >
                        -{{ Math.round((item.discount_unit / item.price_unit) * 100) }}%
                      </span>
                      <span
                        v-if="item.discount_unit > 0"
                        class="text-gray-400 line-through"
                      >
                        {{ formatCurrency(item.price_unit) }}
                      </span>
                      <span class="text-gray-600">
                        {{ formatCurrency(item.final_price_unit) }} × {{ item.qty }}
                      </span>
                    </div>
                    <p class="text-sm font-semibold text-gray-950">
                      {{ formatCurrency(item.subtotal) }}
                    </p>
                  </div>
                </div>
              </div>
            </section>

            <!-- Vouchers card (admin) -->
            <section
              v-if="is_admin && checkout.checkout_vouchers?.length > 0"
              class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-6"
            >
              <h2 class="text-base font-semibold text-gray-950 pb-3 border-b border-gray-100">
                Applied Vouchers
              </h2>
              <div class="divide-y divide-gray-100">
                <div
                  v-for="voucherItem in checkout.checkout_vouchers"
                  :key="voucherItem.id_checkout_voucher"
                  class="flex items-center justify-between py-3 text-sm"
                >
                  <span class="rounded bg-gray-100 px-2.5 py-1 font-mono text-xs font-semibold text-gray-900">
                    {{ voucherItem.code }}
                  </span>
                  <span class="font-medium text-emerald-600">
                    -{{ formatCurrency(voucherItem.discount_amount) }}
                  </span>
                </div>
              </div>
            </section>

            <!-- Notes card -->
            <section
              class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-6"
            >
              <h2 class="text-base font-semibold text-gray-950">Notes</h2>
              <p class="mt-2 text-sm text-gray-600 whitespace-pre-line">
                {{ checkout.notes || "Tidak ada catatan untuk pesanan ini." }}
              </p>
            </section>
          </div>

          <!-- Right column -->
          <div class="flex flex-col gap-6">
            <!-- Customer & shipping -->
            <section
              class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs flex flex-col gap-4"
            >
              <h2 class="text-base font-semibold text-gray-950">
                Customer & Shipping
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
                <p v-if="checkout.user?.username" class="text-xs text-gray-400">
                  Account: @{{ checkout.user.username }}
                </p>
              </div>

              <div class="pt-3 border-t border-gray-100 text-sm">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                  Delivery Address
                </p>
                <p class="mt-1 text-gray-700 leading-relaxed">
                  {{ checkout.shipping_address }}
                </p>
                <p class="mt-1 text-xs text-gray-500">
                  <span v-if="checkout.shipping_label">{{ checkout.shipping_label }} · </span>
                  ZIP: {{ checkout.shipping_zip_code || "-" }}
                </p>
              </div>

              <div class="pt-3 border-t border-gray-100 grid grid-cols-2 gap-3 text-sm">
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
                {{ is_admin ? "Payment Summary" : "Store Summary" }}
              </h2>

              <div class="flex flex-col gap-2 text-sm">
                <div class="flex items-center justify-between text-gray-600">
                  <span>Subtotal</span>
                  <span class="font-medium text-gray-900">
                    {{
                      formatCurrency(
                        is_admin
                          ? checkout.subtotal
                          : scoped_summary.subtotal_before_discount,
                      )
                    }}
                  </span>
                </div>

                <div
                  v-if="
                    (is_admin
                      ? checkout.product_discount_total
                      : scoped_summary.discount_total) > 0
                  "
                  class="flex items-center justify-between text-emerald-600"
                >
                  <span>Product Discount</span>
                  <span class="font-medium">
                    -{{
                      formatCurrency(
                        is_admin
                          ? checkout.product_discount_total
                          : scoped_summary.discount_total,
                      )
                    }}
                  </span>
                </div>

                <div
                  v-if="is_admin && checkout.voucher_discount_total > 0"
                  class="flex items-center justify-between text-emerald-600"
                >
                  <span>Voucher Discount</span>
                  <span class="font-medium">
                    -{{ formatCurrency(checkout.voucher_discount_total) }}
                  </span>
                </div>

                <div
                  v-if="is_admin"
                  class="flex items-center justify-between text-gray-600"
                >
                  <span>Shipping</span>
                  <span class="font-medium text-gray-900">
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
                  <span class="font-bold text-gray-950">
                    {{ is_admin ? "Total" : "Store Subtotal" }}
                  </span>
                  <span class="text-lg font-bold text-gray-950">
                    {{
                      formatCurrency(
                        is_admin
                          ? checkout.total_price
                          : scoped_summary.final_subtotal,
                      )
                    }}
                  </span>
                </div>
              </div>
            </section>
          </div>
        </div>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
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
  checkout: {
    type: Object,
    required: true,
  },
  scoped_summary: {
    type: Object,
    default: () => ({}),
  },
  is_admin: {
    type: Boolean,
    default: false,
  },
});

// Permissions
const { can } = usePermission();

// Delete handler
async function confirmDelete() {
  const result = await Swal.fire({
    title: "Batalkan & hapus checkout?",
    text: `Checkout #${props.checkout.checkout_code} akan dibatalkan (stok dikembalikan) dan dipindahkan ke daftar terhapus.`,
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#111827",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Ya, hapus",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.delete(`/dashboard/checkouts/delete/${props.checkout.id_checkout}`);
  }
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
  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  }).format(dateObj);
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
