<template>
  <div class="min-h-screen bg-canvas font-sans flex flex-col justify-between">
    <!-- Navbar -->
    <Navbar />

    <!-- Main -->
    <main class="max-w-7xl mx-auto px-4 py-6 flex-1 w-full md:px-6 md:py-8 lg:px-8">
      <!-- Page header -->
      <div class="mb-6 md:mb-8">
        <div class="flex flex-col gap-3 mb-3 md:flex-row md:items-center md:justify-between">
          <!-- Breadcrumb -->
          <nav aria-label="Breadcrumb">
            <ol class="flex flex-wrap items-center gap-1.5 text-xs text-ink-muted md:text-sm">
              <li>
                <Link href="/" class="text-ink-muted hover:text-heading transition-colors">
                  Home
                </Link>
              </li>
              <li class="text-ink-subtle select-none" aria-hidden="true">/</li>
              <li>
                <Link href="/cart" class="text-ink-muted hover:text-heading transition-colors">
                  Shopping Cart
                </Link>
              </li>
              <li class="text-ink-subtle select-none" aria-hidden="true">/</li>
              <li class="font-medium text-heading">Checkout</li>
            </ol>
          </nav>

          <!-- Back button -->
          <Link
            href="/cart"
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-strong bg-surface text-xs font-medium text-ink-label hover:text-heading hover:bg-hover transition-colors w-fit md:text-sm"
          >
            <span>&larr;</span>
            <span>Back to Cart</span>
          </Link>
        </div>

        <h1 class="text-2xl font-bold text-heading tracking-tight md:text-3xl">
          Checkout
        </h1>
      </div>

      <!-- Checkout content -->
      <div
        v-if="checkoutItems.length > 0"
        class="grid grid-cols-1 gap-6 items-start md:grid-cols-12 lg:gap-8"
      >
        <!-- Left column -->
        <div class="space-y-6 md:col-span-8">
          <!-- Shipping address -->
          <section class="bg-surface rounded-xl border border-strong shadow-sm p-5 md:p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
              <div class="flex items-center gap-2.5">
                <Icon icon="lucide:map-pin" class="w-5 h-5 text-heading shrink-0" />
                <h2 class="text-base font-bold text-heading md:text-lg">
                  Shipping Address
                </h2>
              </div>
              <button
                type="button"
                @click="handleAddNewAddress"
                class="text-xs font-medium text-ink hover:underline cursor-pointer md:text-sm"
              >
                + Add New Address
              </button>
            </div>

            <div v-if="addresses.length > 0" class="grid grid-cols-1 gap-3 md:grid-cols-2 md:gap-4">
              <label
                v-for="address in addresses"
                :key="address.id_user_address"
                class="relative flex flex-col justify-between p-4 rounded-lg border cursor-pointer transition-all"
                :class="
                  selectedAddressId === address.id_user_address
                    ? 'border-focus ring-1 ring-focus bg-elevated'
                    : 'border-strong bg-surface hover:border-focus'
                "
              >
                <input
                  type="radio"
                  name="shipping_address"
                  :value="address.id_user_address"
                  v-model="selectedAddressId"
                  class="sr-only"
                />
                <div>
                  <div class="flex items-center justify-between gap-2 mb-1.5">
                    <span class="text-sm font-semibold text-heading">
                      {{ recipientName }}
                    </span>
                    <span
                      v-if="address.is_primary"
                      class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-primary text-primary-ink text-xs font-medium"
                    >
                      Primary
                    </span>
                  </div>
                  <p v-if="recipientPhone" class="text-xs text-ink-secondary mb-1 md:text-sm">
                    {{ recipientPhone }}
                  </p>
                  <p class="text-xs text-ink-secondary leading-relaxed md:text-sm">
                    {{ address.address }}
                    <span v-if="address.zip_code">({{ address.zip_code }})</span>
                  </p>
                </div>
                <div class="mt-3 pt-3 border-t border-strong flex items-center justify-between">
                  <span class="text-xs font-medium text-ink-muted">
                    {{ formatAddressLabel(address.label) }}
                  </span>
                  <Icon
                    v-if="selectedAddressId === address.id_user_address"
                    icon="lucide:check-circle-2"
                    class="w-4 h-4 text-heading shrink-0"
                  />
                </div>
              </label>
            </div>

            <div
              v-else
              class="rounded-lg border border-dashed border-strong bg-elevated p-5 text-center"
            >
              <p class="text-sm font-medium text-ink-label">
                Belum ada alamat pengiriman tersimpan.
              </p>
              <p class="text-xs text-ink-muted mt-1">
                Tambahkan alamat pengiriman terlebih dahulu untuk menyelesaikan pesanan.
              </p>
            </div>
          </section>

          <!-- Order items -->
          <section class="bg-surface rounded-xl border border-strong shadow-sm p-5 md:p-6">
            <div class="flex items-center justify-between gap-3 mb-4">
              <div class="flex items-center gap-2.5">
                <Icon icon="lucide:shopping-bag" class="w-5 h-5 text-heading shrink-0" />
                <h2 class="text-base font-bold text-heading md:text-lg">
                  Order Items ({{ checkoutItems.length }})
                </h2>
              </div>
              <span class="text-xs text-ink-muted">
                {{ itemsMetaText }}
              </span>
            </div>

            <div class="divide-y divide-subtle">
              <div
                v-for="item in checkoutItems"
                :key="item.idCartItem || item.productVariantId"
                class="py-4 first:pt-0 last:pb-0 flex items-start gap-3.5 md:gap-4"
              >
                <!-- Product image -->
                <Link :href="`/products/${item.slug}`" class="shrink-0">
                  <div class="w-16 h-20 rounded-lg bg-elevated border border-strong overflow-hidden flex items-center justify-center md:w-20 md:h-24">
                    <img
                      v-if="item.image && !failedItemImages[item.id]"
                      :src="resolveImageUrl(item.image)"
                      :alt="item.name"
                      class="w-full h-full object-cover"
                      @error="markItemImageFailed(item.id)"
                    />
                    <Icon v-else icon="lucide:package" class="w-7 h-7 text-ink-subtle" />
                  </div>
                </Link>

                <!-- Product metadata -->
                <div class="flex-1 min-w-0">
                  <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                      <Link
                        :href="`/products/${item.slug}`"
                        class="text-sm font-semibold text-heading hover:text-ink-secondary transition-colors leading-snug line-clamp-2 md:text-base"
                      >
                        {{ item.name }}
                      </Link>
                      <p v-if="formatVariantDetails(item)" class="text-xs text-ink-muted mt-0.5 md:text-sm">
                        {{ formatVariantDetails(item) }}
                      </p>
                      <p v-if="item.storeName" class="text-xs text-ink-subtle mt-0.5">
                        {{ item.storeName }}
                      </p>
                      <div class="flex flex-wrap items-center gap-2 mt-2">
                        <span
                          v-if="item.productDiscountUnit > 0 && item.activeProductDiscount"
                          class="inline-flex items-center px-1.5 py-0.5 rounded bg-danger-solid text-danger-ink text-xs font-semibold"
                        >
                          {{ formatDiscountBadge(item.activeProductDiscount, item.productDiscountUnit) }}
                        </span>
                        <span
                          v-if="item.productDiscountUnit > 0"
                          class="text-xs text-ink-subtle line-through"
                        >
                          {{ formatCurrency(item.basePriceUnit) }}
                        </span>
                        <span class="text-xs font-medium text-ink-label">
                          {{ formatCurrency(item.finalPriceUnit) }} &times; {{ item.qty }}
                        </span>
                      </div>
                    </div>

                    <div class="text-right shrink-0">
                      <p class="text-sm font-semibold text-heading md:text-base">
                        {{ formatCurrency(item.lineSubtotal) }}
                      </p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <!-- Shipping method -->
          <section class="bg-surface rounded-xl border border-strong shadow-sm p-5 md:p-6">
            <div class="flex items-center gap-2.5 mb-4">
              <Icon icon="lucide:truck" class="w-5 h-5 text-heading shrink-0" />
              <h2 class="text-base font-bold text-heading md:text-lg">
                Shipping Method
              </h2>
            </div>

            <div class="space-y-3">
              <label
                v-for="method in shippingOptions"
                :key="method.id"
                class="flex items-center justify-between gap-3 p-4 rounded-lg border cursor-pointer transition-all"
                :class="
                  selectedShippingId === method.id
                    ? 'border-focus ring-1 ring-focus bg-elevated'
                    : 'border-strong bg-surface hover:border-focus'
                "
              >
                <div class="flex items-center gap-3">
                  <input
                    type="radio"
                    name="shipping_method"
                    :value="method.id"
                    v-model="selectedShippingId"
                    class="w-4 h-4 accent-primary cursor-pointer shrink-0"
                  />
                  <div>
                    <p class="text-sm font-semibold text-heading">
                      {{ method.name }}
                    </p>
                    <p class="text-xs text-ink-muted md:text-sm">
                      {{ method.description }}
                    </p>
                  </div>
                </div>
                <span
                  class="text-sm font-semibold shrink-0"
                  :class="method.price === 0 ? 'text-success' : 'text-heading'"
                >
                  {{ method.price === 0 ? "Free" : formatCurrency(method.price) }}
                </span>
              </label>
            </div>
          </section>

          <!-- Payment method -->
          <section class="bg-surface rounded-xl border border-strong shadow-sm p-5 md:p-6">
            <div class="flex items-center gap-2.5 mb-4">
              <Icon icon="lucide:wallet" class="w-5 h-5 text-heading shrink-0" />
              <h2 class="text-base font-bold text-heading md:text-lg">
                Payment Method
              </h2>
            </div>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-3 md:gap-4">
              <label
                v-for="method in paymentOptions"
                :key="method.id"
                class="flex flex-col items-start gap-3 p-4 rounded-lg border cursor-pointer transition-all"
                :class="
                  selectedPaymentId === method.id
                    ? 'border-focus ring-1 ring-focus bg-elevated'
                    : 'border-strong bg-surface hover:border-focus'
                "
              >
                <input
                  type="radio"
                  name="payment_method"
                  :value="method.id"
                  v-model="selectedPaymentId"
                  class="sr-only"
                />
                <div class="flex items-center justify-between w-full">
                  <Icon :icon="paymentIcon(method.id)" class="w-5 h-5 text-heading" />
                  <Icon
                    v-if="selectedPaymentId === method.id"
                    icon="lucide:check-circle-2"
                    class="w-4 h-4 text-heading"
                  />
                </div>
                <div>
                  <p class="text-sm font-semibold text-heading">
                    {{ method.name }}
                  </p>
                  <p class="text-xs text-ink-muted mt-0.5">
                    {{ method.description }}
                  </p>
                </div>
              </label>
            </div>
          </section>
        </div>

        <!-- Order summary -->
        <aside class="md:col-span-4 md:sticky md:top-24">
          <div class="bg-surface rounded-xl border border-strong shadow-sm p-5 md:p-6">
            <h2 class="text-base font-bold text-heading mb-4 md:text-lg">
              Order Summary
            </h2>

            <!-- Promo voucher -->
            <div class="mb-5">
              <p class="block text-xs font-medium text-ink-muted mb-1.5">
                Promo / Voucher Code
              </p>
              <form @submit.prevent="submitVoucher" class="flex gap-2">
                <input
                  v-model="voucherCode"
                  type="text"
                  placeholder="Enter voucher code"
                  aria-label="Promo or voucher code"
                  :disabled="isApplyingVoucher"
                  class="flex-1 min-w-0 px-3 py-2 bg-input border rounded-lg font-mono text-xs font-medium text-ink placeholder-subtle uppercase focus:outline-none focus:ring-1 focus:ring-focus focus:border-focus"
                  :class="voucherError ? 'border-danger' : 'border-input'"
                />
                <button
                  type="submit"
                  :disabled="isApplyingVoucher || !voucherCode.trim()"
                  class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-hover text-primary-ink text-sm font-medium transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed shrink-0"
                >
                  {{ isApplyingVoucher ? "..." : "Apply" }}
                </button>
              </form>

              <p v-if="voucherError" class="mt-1.5 text-xs text-danger">
                {{ voucherError }}
              </p>

              <!-- Applied vouchers -->
              <div v-if="appliedVouchers.length > 0" class="mt-3 space-y-2">
                <div
                  v-for="voucher in appliedVouchers"
                  :key="voucher.id_voucher || voucher.code"
                  class="rounded-lg border p-2.5 flex items-center justify-between gap-2"
                  :class="
                    voucher.is_valid
                      ? 'border-success-border bg-success-surface'
                      : 'border-warning-border bg-warning-surface'
                  "
                >
                  <div class="min-w-0 flex-1 flex items-start gap-1.5">
                    <Icon
                      :icon="voucher.is_valid ? 'lucide:check-circle-2' : 'lucide:alert-circle'"
                      class="w-4 h-4 shrink-0 mt-0.5"
                      :class="voucher.is_valid ? 'text-success' : 'text-warning'"
                    />
                    <div class="min-w-0">
                      <p
                        class="text-xs"
                        :class="voucher.is_valid ? 'text-success' : 'text-warning'"
                      >
                        Code <span class="font-mono font-bold">{{ voucher.code }}</span>
                        {{ voucher.is_valid ? "applied" : "" }}
                      </p>
                      <p v-if="voucher.is_valid" class="text-xs font-semibold text-success">
                        -{{ formatCurrency(voucher.discount_amount) }}
                      </p>
                      <p v-else class="text-xs text-warning">
                        {{ voucher.invalid_reason }}
                      </p>
                    </div>
                  </div>
                  <button
                    type="button"
                    @click="removeAppliedVoucher(voucher)"
                    class="text-ink-subtle hover:text-danger p-1 rounded transition-colors cursor-pointer shrink-0"
                    title="Remove voucher"
                    aria-label="Remove voucher"
                  >
                    <Icon icon="lucide:x" class="w-4 h-4" />
                  </button>
                </div>
              </div>
            </div>

            <!-- Breakdown -->
            <div class="space-y-3 py-4 border-t border-b border-subtle text-sm">
              <div class="flex items-center justify-between text-ink-muted">
                <span>Subtotal ({{ totalUnits }} items)</span>
                <span class="font-medium text-heading">
                  {{ formatCurrency(summaryData.subtotalBeforeDiscount) }}
                </span>
              </div>

              <div
                v-if="summaryData.productDiscountTotal > 0"
                class="flex items-center justify-between text-success"
              >
                <span>Item Discount Savings</span>
                <span class="font-medium">
                  -{{ formatCurrency(summaryData.productDiscountTotal) }}
                </span>
              </div>

              <div
                v-if="summaryData.voucherDiscountTotal > 0"
                class="flex items-center justify-between text-success"
              >
                <span>
                  Voucher Discount
                  <span v-if="appliedCodesLabel">({{ appliedCodesLabel }})</span>
                </span>
                <span class="font-medium">
                  -{{ formatCurrency(summaryData.voucherDiscountTotal) }}
                </span>
              </div>

              <div class="flex items-center justify-between text-ink-muted">
                <span>Shipping</span>
                <span
                  class="font-medium"
                  :class="shippingCost === 0 ? 'text-success' : 'text-heading'"
                >
                  {{ shippingCost === 0 ? "Free" : formatCurrency(shippingCost) }}
                </span>
              </div>
            </div>

            <!-- Total -->
            <div class="flex items-center justify-between py-4">
              <span class="text-base font-bold text-heading md:text-lg">Total</span>
              <span class="text-xl font-bold text-heading md:text-2xl">
                {{ formatCurrency(grandTotalWithShipping) }}
              </span>
            </div>

            <!-- Actions -->
            <div class="space-y-2.5">
              <button
                type="button"
                @click="handlePlaceOrder"
                :disabled="addresses.length === 0 || isSubmitting"
                class="w-full py-3.5 px-5 rounded-xl bg-primary hover:bg-primary-hover active:bg-primary-active text-primary-ink text-sm font-semibold transition-colors shadow-xs cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed md:text-base"
              >
                {{ isSubmitting ? "Processing..." : "Place Order" }}
              </button>
              <button
                type="button"
                @click="handleCancelCheckout"
                class="w-full py-2.5 px-4 rounded-xl bg-transparent text-danger hover:bg-danger-surface text-sm font-medium transition-colors cursor-pointer"
              >
                Cancel Checkout
              </button>
            </div>

            <!-- Trust indicators -->
            <div class="mt-5 pt-4 border-t border-subtle space-y-2">
              <div class="flex items-center gap-2 text-xs text-ink-muted">
                <Icon icon="lucide:check-circle-2" class="w-4 h-4 text-success shrink-0" />
                <span>256-bit SSL encrypted checkout</span>
              </div>
              <div class="flex items-center gap-2 text-xs text-ink-muted">
                <Icon icon="lucide:check-circle-2" class="w-4 h-4 text-success shrink-0" />
                <span>30-day complimentary returns</span>
              </div>
              <div class="flex items-center gap-2 text-xs text-ink-muted">
                <Icon icon="lucide:check-circle-2" class="w-4 h-4 text-success shrink-0" />
                <span>Authenticity &amp; quality guaranteed</span>
              </div>
            </div>
          </div>
        </aside>
      </div>

      <!-- Empty state -->
      <div v-else class="max-w-xl mx-auto my-8">
        <div class="bg-surface rounded-xl border border-strong shadow-sm p-8 text-center md:p-12">
          <div class="w-16 h-16 bg-elevated rounded-full flex items-center justify-center mx-auto mb-4 text-ink-subtle">
            <Icon icon="lucide:shopping-bag" class="w-8 h-8" />
          </div>
          <h2 class="text-lg font-bold text-heading mb-2 md:text-xl">
            No items selected for checkout
          </h2>
          <p class="text-xs text-ink-muted mb-6 md:text-sm">
            Pilih produk di keranjang Anda terlebih dahulu untuk melanjutkan proses checkout.
          </p>
          <div class="flex flex-col gap-3 justify-center md:flex-row">
            <Link
              href="/cart"
              class="inline-flex items-center justify-center bg-primary hover:bg-primary-hover text-primary-ink font-semibold py-2.5 px-6 rounded-lg text-sm transition-colors"
            >
              Back to Cart
            </Link>
            <Link
              href="/products"
              class="inline-flex items-center justify-center border border-strong bg-surface hover:bg-hover text-ink-label font-semibold py-2.5 px-6 rounded-lg text-sm transition-colors"
            >
              Browse Products
            </Link>
          </div>
        </div>
      </div>
    </main>

    <!-- Footer -->
    <Footer />
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import { Link, router, usePage } from "@inertiajs/vue3";
import Swal from "sweetalert2";
import Navbar from "./Components/navbar.vue";
import Footer from "./Components/footer.vue";
import { useCart } from "../useCart.js";
import { formatCurrency, formatDiscountBadge } from "../formatCurrency.js";
import { resolveImageUrl } from "../resolveImageUrl.js";

// Props
const props = defineProps({
  checkout_items: {
    type: Array,
    default: () => [],
  },
  applied_vouchers: {
    type: Array,
    default: () => [],
  },
  checkout_summary: {
    type: Object,
    default: () => null,
  },
  addresses: {
    type: Array,
    default: () => [],
  },
  recipient: {
    type: Object,
    default: () => ({}),
  },
  shipping_methods: {
    type: Array,
    default: () => [],
  },
  payment_methods: {
    type: Array,
    default: () => [],
  },
  source: {
    type: String,
    default: "cart",
  },
});

const page = usePage();
const { applyVoucher: handleApplyVoucher, removeVoucher: handleRemoveVoucher } = useCart();

// State
const voucherCode = ref("");
const isApplyingVoucher = ref(false);
const isSubmitting = ref(false);
const localVoucherError = ref("");
const failedItemImages = ref<Record<string, boolean>>({});

const addresses = computed(() => (props.addresses as any[]) ?? []);
const shippingOptions = computed(() => (props.shipping_methods as any[]) ?? []);
const paymentOptions = computed(() => (props.payment_methods as any[]) ?? []);
const appliedVouchers = computed(() => (props.applied_vouchers as any[]) ?? []);

const defaultAddressId =
  addresses.value.find((address: any) => address.is_primary)?.id_user_address ??
  addresses.value[0]?.id_user_address ??
  "";

const defaultShippingId = shippingOptions.value[0]?.id ?? "regular";
const defaultPaymentId = paymentOptions.value[1]?.id ?? paymentOptions.value[0]?.id ?? "ewallet";

const selectedAddressId = ref(defaultAddressId);
const selectedShippingId = ref(defaultShippingId);
const selectedPaymentId = ref(defaultPaymentId);

watch(addresses, (nextAddresses) => {
  if (!nextAddresses.some((address: any) => address.id_user_address === selectedAddressId.value)) {
    selectedAddressId.value =
      nextAddresses.find((address: any) => address.is_primary)?.id_user_address ??
      nextAddresses[0]?.id_user_address ??
      "";
  }
});

// Recipient
const recipientName = computed(() => (props.recipient as any)?.name || "Customer");
const recipientPhone = computed(() => (props.recipient as any)?.number_phone || "");

// Items
const checkoutItems = computed(() => {
  return ((props.checkout_items as any[]) ?? []).map((item: any) => ({
    id: item.id_cart_item ?? item.product_variant_id,
    idCartItem: item.id_cart_item,
    productVariantId: item.product_variant_id,
    name: item.name ?? "Product",
    variantName: item.variant_name ?? "",
    color: item.color ?? "",
    size: item.size ?? "",
    storeName: item.store_name ?? "",
    categoryName: item.category_name ?? "",
    slug: item.slug ?? "",
    basePriceUnit: Number(item.base_price_unit ?? 0),
    productDiscountUnit: Number(item.product_discount_unit ?? 0),
    finalPriceUnit: Number(item.final_price_unit ?? item.base_price_unit ?? 0),
    lineSubtotal: Number(item.line_subtotal ?? 0),
    activeProductDiscount: item.active_product_discount ?? null,
    qty: Number(item.qty ?? 1),
    image: item.image ?? "",
  }));
});

const totalUnits = computed(() => {
  return checkoutItems.value.reduce((sum: number, item: any) => sum + item.qty, 0);
});

const itemsMetaText = computed(() => {
  return `${totalUnits.value} ${totalUnits.value === 1 ? "unit" : "units"}`;
});

// Summary
const summaryData = computed(() => {
  const source: any = props.checkout_summary ?? {};
  return {
    subtotalBeforeDiscount: Number(source.subtotal_before_discount ?? 0),
    productDiscountTotal: Number(source.product_discount_total ?? 0),
    voucherDiscountTotal: Number(source.voucher_discount_total ?? 0),
    grandTotal: Number(source.grand_total ?? 0),
  };
});

const selectedShipping = computed(() => {
  return (
    shippingOptions.value.find((method: any) => method.id === selectedShippingId.value) ??
    shippingOptions.value[0] ?? { id: "regular", name: "Regular", price: 0 }
  );
});

const selectedPayment = computed(() => {
  return (
    paymentOptions.value.find((method: any) => method.id === selectedPaymentId.value) ??
    paymentOptions.value[0] ?? { id: "ewallet", name: "E-Wallet / QRIS" }
  );
});

const shippingCost = computed(() => Number(selectedShipping.value?.price ?? 0));

const grandTotalWithShipping = computed(() => {
  return summaryData.value.grandTotal + shippingCost.value;
});

const appliedCodesLabel = computed(() => {
  return appliedVouchers.value
    .filter((voucher: any) => voucher.is_valid)
    .map((voucher: any) => voucher.code)
    .join(", ");
});

const voucherError = computed(() => {
  return localVoucherError.value || (page.props.errors as any)?.code || "";
});

// Helpers
function markItemImageFailed(itemId: string) {
  failedItemImages.value = { ...failedItemImages.value, [itemId]: true };
}

function formatAddressLabel(label: string) {
  if (!label) return "Saved Address";
  const normalized = String(label).toLowerCase();
  if (normalized === "home") return "Home Address";
  if (normalized === "office") return "Office Address";
  if (normalized === "apartment") return "Apartment";
  if (normalized === "main") return "Main Address";
  return label;
}

function formatVariantDetails(item: any) {
  const parts: string[] = [];
  if (item.color) parts.push(`Color: ${item.color}`);
  if (item.size) parts.push(`Size: ${item.size}`);
  if (parts.length > 0) return parts.join(" · ");
  return item.variantName ? `Variant: ${item.variantName}` : "";
}

function paymentIcon(methodId: string) {
  if (methodId === "bank_transfer") return "lucide:landmark";
  if (methodId === "card") return "lucide:credit-card";
  return "lucide:qr-code";
}

// Actions
function submitVoucher() {
  const trimmedCode = String(voucherCode.value || "").trim();
  if (!trimmedCode) {
    localVoucherError.value = "Kode voucher tidak boleh kosong.";
    return;
  }

  localVoucherError.value = "";
  isApplyingVoucher.value = true;

  handleApplyVoucher(trimmedCode, {
    onSuccess: () => {
      voucherCode.value = "";
    },
    onError: (errorMessage: any) => {
      if (typeof errorMessage === "string") {
        localVoucherError.value = errorMessage;
      } else if (errorMessage?.code) {
        localVoucherError.value = errorMessage.code;
      }
    },
    onFinish: () => {
      isApplyingVoucher.value = false;
    },
  });
}

async function removeAppliedVoucher(voucher: any) {
  const result = await Swal.fire({
    icon: "warning",
    title: "Remove Voucher?",
    text: `Remove voucher ${voucher.code} from this checkout?`,
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonText: "Yes, remove",
    cancelButtonText: "Cancel",
    buttonsStyling: false,
    customClass: {
      confirmButton:
        "rounded-lg bg-danger-solid px-4 py-2 text-sm font-medium text-danger-ink hover:bg-danger-solid-hover transition-colors cursor-pointer",
      cancelButton:
        "rounded-lg border border-strong bg-elevated px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors cursor-pointer",
    },
  });
  if (!result.isConfirmed) return;

  localVoucherError.value = "";
  handleRemoveVoucher(voucher);
}

function handleAddNewAddress() {
  Swal.fire({
    icon: "info",
    title: "Alamat Pengiriman",
    text: "Fitur tambah dan ubah alamat pengiriman akan tersedia setelah modul manajemen alamat diaktifkan.",
    buttonsStyling: false,
    customClass: {
      confirmButton:
        "rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-ink hover:bg-primary-hover transition-colors cursor-pointer",
    },
  });
}

function handlePlaceOrder() {
  if (!selectedAddressId.value) {
    Swal.fire({
      icon: "warning",
      title: "Pilih Alamat Pengiriman",
      text: "Silakan pilih alamat pengiriman terlebih dahulu sebelum melanjutkan.",
      buttonsStyling: false,
      customClass: {
        confirmButton:
          "rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-ink hover:bg-primary-hover transition-colors cursor-pointer",
      },
    });
    return;
  }

  if (isSubmitting.value) {
    return;
  }

  isSubmitting.value = true;

  router.post(
    "/checkout/store",
    {
      user_address_id: selectedAddressId.value,
      shipping_method: selectedShippingId.value,
      payment_method: selectedPaymentId.value,
      source: props.source,
    },
    {
      onError: (errors: any) => {
        const firstError =
          errors?.items ||
          errors?.voucher ||
          errors?.user_address_id ||
          errors?.shipping_method ||
          errors?.payment_method ||
          Object.values(errors || {})[0] ||
          "Pesanan gagal diproses. Silakan coba lagi.";

        Swal.fire({
          icon: "error",
          title: "Checkout Gagal",
          text: String(firstError),
          buttonsStyling: false,
          customClass: {
            confirmButton:
              "rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-ink hover:bg-primary-hover transition-colors cursor-pointer",
          },
        });
      },
      onFinish: () => {
        isSubmitting.value = false;
      },
    },
  );
}

function handleCancelCheckout() {
  Swal.fire({
    icon: "warning",
    title: "Batalkan Checkout?",
    text: "Anda akan kembali ke halaman keranjang belanja.",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonText: "Kembali ke Cart",
    cancelButtonText: "Lanjutkan Checkout",
    buttonsStyling: false,
    customClass: {
      confirmButton:
        "rounded-lg bg-danger-solid px-4 py-2 text-sm font-medium text-danger-ink hover:bg-danger-solid-hover transition-colors cursor-pointer",
      cancelButton:
        "rounded-lg border border-strong bg-elevated px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors cursor-pointer",
    },
  }).then((result) => {
    if (result.isConfirmed) {
      router.visit("/cart");
    }
  });
}
</script>
