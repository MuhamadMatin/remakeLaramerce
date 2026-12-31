<template>
  <div class="min-h-screen bg-canvas font-sans flex flex-col justify-between">
    <!-- Navbar -->
    <Navbar />

    <!-- Main -->
    <main
      class="max-w-7xl mx-auto px-4 py-6 flex-1 w-full md:px-6 md:py-8 lg:px-8 lg:py-10"
    >
      <!-- Breadcrumb -->
      <Breadcrumb
        :items="[{ label: 'Home', href: '/' }, { label: 'Shopping Cart' }]"
      />

      <!-- Title -->
      <h1
        class="text-2xl font-bold text-heading tracking-tight mb-6 md:text-3xl md:mb-8"
      >
        Shopping Cart
      </h1>

      <!-- Content -->
      <div
        v-if="displayItems.length > 0"
        class="grid grid-cols-1 gap-6 items-start lg:grid-cols-12 lg:gap-8"
      >
        <!-- Items -->
        <div class="flex flex-col gap-4 lg:col-span-8">
          <!-- Toolbar -->
          <div
            class="flex items-center justify-between bg-surface rounded-lg border border-subtle oled:border-strong p-4 md:px-6"
          >
            <label
              class="flex items-center gap-3 cursor-pointer text-sm font-medium text-ink-label select-none"
            >
              <input
                type="checkbox"
                :checked="isAllSelected"
                @change="toggleSelectAll"
                class="w-4 h-4 rounded accent-primary border-input focus:ring-focus cursor-pointer"
              />
              <span>Select All ({{ displayItems.length }} items)</span>
            </label>
            <button
              type="button"
              @click="clearCart"
              class="text-xs text-danger hover:text-hard-danger hover:underline cursor-pointer md:text-sm font-medium"
            >
              Clear Cart
            </button>
          </div>

          <!-- Cards -->
          <div
            v-for="item in displayItems"
            :key="item.id"
            class="bg-surface rounded-lg border border-subtle oled:border-strong p-4 transition-shadow md:p-6"
          >
            <div
              class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
            >
              <!-- Info -->
              <div class="flex items-center gap-3 min-w-0 flex-1 md:gap-4">
                <!-- Checkbox -->
                <input
                  type="checkbox"
                  :checked="item.isSelected"
                  @change="toggleSelect(item)"
                  class="w-4 h-4 rounded accent-primary border-input focus:ring-focus cursor-pointer shrink-0"
                />

                <!-- Image -->
                <Link :href="`/products/${item.slug}`" class="shrink-0">
                  <div
                    class="w-16 h-16 bg-elevated rounded-xl overflow-hidden border border-subtle oled:border-strong flex items-center justify-center md:w-20 md:h-20"
                  >
                    <img
                      v-if="item.image && !failedItemImages[item.id]"
                      :src="resolveImageUrl(item.image)"
                      :alt="item.name"
                      class="w-full h-full object-cover"
                      @error="markItemImageFailed(item.id)"
                    />
                    <Icon
                      v-else
                      icon="lucide:package"
                      class="w-8 h-8 text-ink-subtle"
                    />
                  </div>
                </Link>

                <!-- Details -->
                <div class="min-w-0 flex-1">
                  <Link
                    :href="`/products/${item.slug}`"
                    class="font-semibold text-heading hover:text-ink-secondary transition-colors text-sm leading-snug line-clamp-2 md:text-base"
                  >
                    {{ item.name }}
                  </Link>
                  <p
                    v-if="item.variantName"
                    class="text-xs text-ink-muted mt-0.5"
                  >
                    Variant: {{ item.variantName }}
                  </p>
                  <p
                    v-if="item.storeName || item.categoryName"
                    class="text-xs text-ink-subtle mt-0.5"
                  >
                    <span v-if="item.storeName">{{ item.storeName }}</span>
                    <span v-if="item.storeName && item.categoryName">
                      &middot;
                    </span>
                    <span v-if="item.categoryName">{{
                      item.categoryName
                    }}</span>
                  </p>

                  <!-- Unit price -->
                  <div class="flex flex-wrap items-center gap-2 mt-1.5">
                    <p class="text-heading font-semibold text-sm md:text-base">
                      {{ formatCurrency(item.finalPriceUnit) }}
                    </p>
                    <p
                      v-if="item.productDiscountUnit > 0"
                      class="text-xs text-ink-subtle line-through"
                    >
                      {{ formatCurrency(item.basePriceUnit) }}
                    </p>
                    <span
                      v-if="
                        item.productDiscountUnit > 0 &&
                        item.activeProductDiscount
                      "
                      class="bg-danger-solid text-danger-ink text-xs font-bold px-1.5 py-0.5 rounded"
                    >
                      {{
                        formatDiscountBadge(
                          item.activeProductDiscount,
                          item.productDiscountUnit,
                        )
                      }}
                    </span>
                  </div>
                </div>
              </div>

              <!-- Controls -->
              <div
                class="flex items-center justify-between gap-4 w-full pt-2 border-t border-subtle md:w-auto md:pt-0 md:border-t-0 md:justify-end"
              >
                <!-- Qty -->
                <div class="flex items-center gap-2">
                  <div
                    class="inline-flex items-center border border-strong rounded-lg bg-surface overflow-hidden shadow-2xs"
                  >
                    <button
                      type="button"
                      @click="decrementQty(item)"
                      class="w-8 h-8 flex items-center justify-center text-ink-muted hover:bg-hover active:bg-elevated transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                      :disabled="item.qty <= 1"
                      aria-label="Decrease quantity"
                    >
                      <Icon icon="lucide:minus" class="w-3.5 h-3.5" />
                    </button>
                    <span
                      class="w-9 h-8 flex items-center justify-center text-xs font-semibold text-heading border-x border-strong select-none md:text-sm"
                    >
                      {{ item.qty }}
                    </span>
                    <button
                      type="button"
                      @click="incrementQty(item)"
                      class="w-8 h-8 flex items-center justify-center text-ink-muted hover:bg-hover active:bg-elevated transition-colors cursor-pointer"
                      aria-label="Increase quantity"
                    >
                      <Icon icon="lucide:plus" class="w-3.5 h-3.5" />
                    </button>
                  </div>

                  <!-- Delete -->
                  <button
                    type="button"
                    @click="removeItem(item)"
                    class="text-danger hover:bg-danger-surface p-1.5 rounded-lg transition-colors cursor-pointer"
                    title="Remove item"
                    aria-label="Remove item"
                  >
                    <Icon icon="lucide:trash-2" class="w-4 h-4" />
                  </button>
                </div>

                <!-- Subtotal -->
                <div class="text-right min-w-20">
                  <p class="text-base font-bold text-heading md:text-lg">
                    {{ formatCurrency(item.lineSubtotal) }}
                  </p>
                  <p
                    v-if="item.lineProductDiscountTotal > 0"
                    class="text-xs text-ink-subtle line-through"
                  >
                    {{ formatCurrency(item.lineBaseSubtotal) }}
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Back -->
          <div
            class="flex items-center justify-between pt-2 px-1 text-sm font-medium"
          >
            <Link
              href="/products"
              class="text-ink hover:text-ink-secondary hover:underline inline-flex items-center gap-1.5 transition-colors"
            >
              <span>&larr;</span>
              <span>Continue Shopping</span>
            </Link>
          </div>
        </div>

        <!-- Summary -->
        <div class="lg:col-span-4">
          <div
            class="bg-surface rounded-lg border border-subtle oled:border-strong p-6 md:p-8 lg:sticky lg:top-24"
          >
            <h2 class="text-lg font-bold text-heading mb-6">Order Summary</h2>

            <!-- Voucher -->
            <div class="mb-6 pb-6 border-b border-subtle">
              <p
                class="text-xs font-semibold uppercase tracking-wider text-ink-subtle mb-2"
              >
                Promo / Voucher Code
              </p>

              <form @submit.prevent="submitVoucher" class="flex gap-2">
                <input
                  v-model="voucherCode"
                  type="text"
                  placeholder="Enter voucher code"
                  :disabled="isApplyingVoucher"
                  class="flex-1 min-w-0 rounded-lg border bg-input px-3 py-2 text-sm text-ink placeholder-subtle uppercase focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  :class="voucherError ? 'border-danger' : 'border-input'"
                />
                <button
                  type="submit"
                  :disabled="
                    isApplyingVoucher ||
                    (isAuthenticated && !voucherCode.trim()) ||
                    (!isAuthenticated && selectedItemsCount === 0)
                  "
                  class="bg-primary hover:bg-primary-hover active:bg-primary-active text-primary-ink font-semibold px-4 py-2 rounded-lg text-sm transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed shrink-0"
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
                  class="rounded-lg border p-3 flex items-start justify-between gap-2"
                  :class="
                    voucher.is_valid
                      ? 'border-strong bg-elevated'
                      : 'border-warning-border bg-warning-surface'
                  "
                >
                  <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-1.5">
                      <span class="font-mono text-xs font-bold text-heading">
                        {{ voucher.code }}
                      </span>
                      <span
                        class="text-xs font-medium px-1.5 py-0.5 rounded bg-surface border border-strong text-ink-secondary"
                      >
                        {{
                          voucher.scope === "platform"
                            ? "Platform"
                            : voucher.store_name || "Store"
                        }}
                      </span>
                    </div>
                    <p
                      v-if="voucher.categories && voucher.categories.length > 0"
                      class="text-xs text-ink-muted mt-1"
                    >
                      Kategori:
                      {{ formatVoucherCategories(voucher.categories) }}
                    </p>
                    <p
                      v-if="voucher.is_valid"
                      class="text-xs font-semibold text-success mt-1"
                    >
                      -{{ formatCurrency(voucher.discount_amount) }}
                    </p>
                    <p v-else class="text-xs text-warning mt-1">
                      {{ voucher.invalid_reason }}
                    </p>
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

              <!-- Available vouchers -->
              <div
                v-if="availableVouchers.length > 0"
                class="mt-4 pt-4 border-t border-subtle"
              >
                <div class="mb-2 flex items-baseline justify-between gap-2">
                  <p
                    class="text-xs font-semibold uppercase tracking-wider text-ink-subtle"
                  >
                    Top Vouchers ({{ availableVouchers.length }})
                  </p>
                  <p class="text-xs text-ink-subtle">
                    Maks. 15 voucher diskon tertinggi
                  </p>
                </div>
                <div class="max-h-56 overflow-y-auto space-y-2 pr-1">
                  <div
                    v-for="voucher in availableVouchers"
                    :key="voucher.id_voucher"
                    class="rounded-lg border border-strong bg-surface p-3 flex items-start justify-between gap-2"
                  >
                    <div class="min-w-0 flex-1">
                      <div class="flex flex-wrap items-center gap-1.5">
                        <span class="font-mono text-xs font-bold text-heading">
                          {{ voucher.code }}
                        </span>
                        <span
                          class="text-xs font-medium px-1.5 py-0.5 rounded bg-elevated text-ink-secondary"
                        >
                          {{
                            voucher.scope === "platform"
                              ? "Platform"
                              : voucher.store_name || "Store"
                          }}
                        </span>
                      </div>
                      <p class="text-xs font-medium text-ink-strong mt-1">
                        {{ formatVoucherOffer(voucher) }}
                      </p>
                      <p
                        v-if="voucher.min_purchase > 0"
                        class="text-xs text-ink-muted mt-0.5"
                      >
                        Min. spend {{ formatCurrency(voucher.min_purchase) }}
                      </p>
                      <p
                        v-if="
                          voucher.categories && voucher.categories.length > 0
                        "
                        class="text-xs text-ink-muted mt-0.5"
                      >
                        Kategori:
                        {{ formatVoucherCategories(voucher.categories) }}
                      </p>
                    </div>
                    <span
                      v-if="isVoucherApplied(voucher.code)"
                      class="text-xs font-semibold text-success bg-success-surface border border-success-border px-2 py-1 rounded-md shrink-0"
                    >
                      Applied
                    </span>
                    <button
                      v-else
                      type="button"
                      @click="applyVoucherByCode(voucher.code)"
                      :disabled="isApplyingVoucher || selectedItemsCount === 0"
                      class="text-xs font-semibold text-ink bg-elevated hover:bg-hover px-2.5 py-1 rounded-md transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed shrink-0"
                    >
                      Use
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Breakdown -->
            <div class="space-y-4 text-sm">
              <div class="flex items-center justify-between">
                <span class="text-ink-muted">
                  Subtotal ({{ selectedItemsCount }} selected)
                </span>
                <span class="font-medium text-heading">
                  {{ formatCurrency(orderSummary.subtotalBeforeDiscount) }}
                </span>
              </div>

              <div
                v-if="orderSummary.productDiscountTotal > 0"
                class="flex items-center justify-between"
              >
                <span class="text-ink-muted">Product Discount</span>
                <span class="font-medium text-success">
                  -{{ formatCurrency(orderSummary.productDiscountTotal) }}
                </span>
              </div>

              <div
                v-if="orderSummary.voucherDiscountTotal > 0"
                class="flex items-center justify-between"
              >
                <span class="text-ink-muted">Voucher Discount</span>
                <span class="font-medium text-success">
                  -{{ formatCurrency(orderSummary.voucherDiscountTotal) }}
                </span>
              </div>

              <div class="flex items-center justify-between">
                <p class="text-ink-muted">Shipping</p>
                <p class="text-xs text-ink-subtle md:text-sm">
                  Calculated at checkout
                </p>
              </div>

              <!-- Total -->
              <div class="border-t border-subtle pt-4 mt-4">
                <div class="flex items-center justify-between">
                  <p class="text-base font-bold text-heading">Total</p>
                  <p class="text-xl font-bold text-heading">
                    {{ formatCurrency(orderSummary.grandTotal) }}
                  </p>
                </div>
              </div>
            </div>

            <!-- Checkout -->
            <div v-if="!isAuthenticated">
              <Link
                href="/login"
                class="w-full mt-6 bg-primary hover:bg-primary-hover active:bg-primary-active text-primary-ink font-semibold py-3 px-4 rounded-xl text-sm transition-colors duration-150 flex items-center justify-center gap-2 text-center md:text-base"
              >
                Login to Checkout
              </Link>
              <p class="text-center mt-2 text-xs text-ink-subtle">
                Keranjang dan voucher yang dipilih akan tersimpan otomatis
                setelah login.
              </p>
              <p class="text-center mt-3 text-sm text-ink-muted">
                Or
                <Link
                  href="/register"
                  class="text-ink hover:text-ink-secondary hover:underline font-medium"
                >
                  create an account
                </Link>
              </p>
            </div>
            <div v-else>
              <Link
                v-if="selectedItemsCount > 0"
                href="/checkout"
                class="w-full mt-6 bg-primary hover:bg-primary-hover active:bg-primary-active text-primary-ink font-semibold py-3 px-4 rounded-xl text-sm transition-colors duration-150 flex items-center justify-center gap-2 text-center md:text-base"
              >
                Proceed to Checkout
              </Link>
              <button
                v-else
                type="button"
                disabled
                class="w-full mt-6 bg-primary text-primary-ink font-semibold py-3 px-4 rounded-xl text-sm flex items-center justify-center gap-2 text-center opacity-50 cursor-not-allowed md:text-base"
              >
                Proceed to Checkout
              </button>
            </div>

            <!-- Benefits -->
            <div
              class="mt-8 pt-6 border-t border-subtle space-y-3 text-xs text-ink-secondary md:text-sm"
            >
              <div class="flex items-center gap-2">
                <Icon
                  icon="lucide:check"
                  class="w-4 h-4 text-success shrink-0"
                />
                <p>Secure Checkout</p>
              </div>
              <div class="flex items-center gap-2">
                <Icon
                  icon="lucide:check"
                  class="w-4 h-4 text-success shrink-0"
                />
                <p>Free Shipping on orders over $100</p>
              </div>
              <div class="flex items-center gap-2">
                <Icon
                  icon="lucide:check"
                  class="w-4 h-4 text-success shrink-0"
                />
                <p>Easy Returns</p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Empty -->
      <div v-else class="max-w-2xl mx-auto my-6 space-y-6 md:my-10">
        <div
          class="bg-surface rounded-lg border border-subtle oled:border-strong p-10 text-center md:p-16"
        >
          <div
            class="w-20 h-20 bg-elevated rounded-full flex items-center justify-center mx-auto mb-5 text-ink-subtle"
          >
            <Icon icon="lucide:shopping-cart" class="w-10 h-10" />
          </div>

          <h2 class="text-xl font-bold text-heading mb-2 md:text-2xl">
            Your cart is empty
          </h2>

          <p class="text-sm text-ink-muted mb-8 max-w-sm mx-auto">
            Add some products to get started!
          </p>

          <Link
            href="/products"
            class="inline-flex items-center justify-center bg-primary hover:bg-primary-hover active:bg-primary-active text-primary-ink font-semibold py-3 px-8 rounded-md text-sm transition-colors md:text-base"
          >
            Start Shopping
          </Link>
        </div>

        <!-- Empty vouchers -->
        <div
          v-if="availableVouchers.length > 0"
          class="bg-surface rounded-lg border border-subtle oled:border-strong p-6"
        >
          <div class="mb-3 flex items-baseline justify-between gap-2">
            <p
              class="text-xs font-semibold uppercase tracking-wider text-ink-subtle"
            >
              Top Vouchers ({{ availableVouchers.length }})
            </p>
            <p class="text-xs text-ink-subtle">
              Maks. 15 voucher diskon tertinggi
            </p>
          </div>
          <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
            <div
              v-for="voucher in availableVouchers"
              :key="voucher.id_voucher"
              class="rounded-lg border border-strong bg-elevated p-3"
            >
              <div class="flex flex-wrap items-center gap-1.5">
                <span class="font-mono text-xs font-bold text-heading">
                  {{ voucher.code }}
                </span>
                <span
                  class="text-xs font-medium px-1.5 py-0.5 rounded bg-surface border border-strong text-ink-secondary"
                >
                  {{
                    voucher.scope === "platform"
                      ? "Platform"
                      : voucher.store_name || "Store"
                  }}
                </span>
              </div>
              <p class="text-xs font-medium text-ink-strong mt-1">
                {{ formatVoucherOffer(voucher) }}
              </p>
              <p
                v-if="voucher.min_purchase > 0"
                class="text-xs text-ink-muted mt-0.5"
              >
                Min. spend {{ formatCurrency(voucher.min_purchase) }}
              </p>
              <p
                v-if="voucher.categories && voucher.categories.length > 0"
                class="text-xs text-ink-muted mt-0.5"
              >
                Kategori: {{ formatVoucherCategories(voucher.categories) }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </main>

    <!-- Footer -->
    <Footer />
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import { Link, usePage } from "@inertiajs/vue3";
import Swal from "sweetalert2";
import Navbar from "./Components/navbar.vue";
import Footer from "./Components/footer.vue";
import Breadcrumb from "./Components/breadcrumb.vue";
import { useCart, showCartToast } from "../useCart.js";
import { formatCurrency, formatDiscountBadge } from "../formatCurrency.js";
import { resolveImageUrl } from "../resolveImageUrl.js";

// Props
const props = defineProps({
  cart_items: {
    type: Array,
    default: () => [],
  },
  applied_vouchers: {
    type: Array,
    default: () => [],
  },
  cart_summary: {
    type: Object,
    default: () => null,
  },
  available_vouchers: {
    type: Array,
    default: () => [],
  },
});

const page = usePage();
const voucherCode = ref("");
const isApplyingVoucher = ref(false);
const localVoucherError = ref("");
const guestCalculatedItems = ref<any[]>([]);
const guestAppliedVouchers = ref<any[]>([]);
const guestSummary = ref<any>(null);
const failedItemImages = ref<Record<string, boolean>>({});
let lastFlashSuccess = "";

const {
  localCart,
  isAuthenticated,
  syncCart,
  updateQty,
  toggleSelect: handleToggleSelect,
  setAllSelected,
  removeItem: handleRemoveItem,
  clearCart: handleClearCart,
  applyVoucher: handleApplyVoucher,
  removeVoucher: handleRemoveVoucher,
} = useCart();

// Flash message
function showFlashSuccess(message: any) {
  if (!message || message === lastFlashSuccess) {
    return;
  }
  lastFlashSuccess = message;
  showCartToast("success", String(message));
}

// Mount
onMounted(() => {
  if (isAuthenticated.value) {
    syncCart();
  }
  showFlashSuccess((page.props as any)?.flash?.success);
});

watch(
  () => (page.props as any)?.flash?.success,
  (message) => {
    showFlashSuccess(message);
  },
);

// Reset guest calculation
function resetGuestCalculation() {
  if (!isAuthenticated.value) {
    guestCalculatedItems.value = [];
    guestSummary.value = null;
  }
}

// Image fallback
function markItemImageFailed(itemId: string) {
  failedItemImages.value = { ...failedItemImages.value, [itemId]: true };
}

function formatVoucherCategories(categories: any[]) {
  return categories.map((category: any) => category.name).join(", ");
}

function formatVoucherOffer(voucher: any) {
  if (voucher.discount_type === "percentage") {
    const baseText = `${Number(voucher.discount_value)}% OFF`;
    if (voucher.max_discount) {
      return `${baseText} (max ${formatCurrency(voucher.max_discount)})`;
    }
    return baseText;
  }
  return `${formatCurrency(voucher.discount_value)} OFF`;
}

// Normalize backend item
function normalizeServerItem(item: any) {
  return {
    id: item.id_cart_item,
    idCartItem: item.id_cart_item,
    productVariantId: item.product_variant_id,
    name: item.name ?? "Product",
    variantName: item.variant_name ?? "",
    storeName: item.store_name ?? "",
    categoryName: item.category_name ?? "",
    slug: item.slug ?? "",
    basePriceUnit: Number(item.base_price_unit ?? 0),
    productDiscountUnit: Number(item.product_discount_unit ?? 0),
    finalPriceUnit: Number(item.final_price_unit ?? item.base_price_unit ?? 0),
    lineBaseSubtotal: Number(item.line_base_subtotal ?? 0),
    lineProductDiscountTotal: Number(item.line_product_discount_total ?? 0),
    lineSubtotal: Number(item.line_subtotal ?? 0),
    activeProductDiscount: item.active_product_discount ?? null,
    qty: Number(item.qty ?? 1),
    image: item.image ?? "",
    isSelected: Boolean(item.is_selected),
    stock: Number(item.stock ?? 99),
  };
}

// Items
const displayItems = computed(() => {
  if (isAuthenticated.value) {
    return (props.cart_items as any[]).map(normalizeServerItem);
  }

  if (guestCalculatedItems.value.length > 0) {
    return guestCalculatedItems.value.map(normalizeServerItem);
  }

  return localCart.value.map((item: any) => {
    const qty = Number(item.qty || 1);
    const price = Number(item.price_unit || item.price || 0);
    return {
      id: item.product_variant_id ?? item.id,
      idCartItem: null,
      productVariantId: item.product_variant_id,
      name: item.name ?? "Product",
      variantName: item.variant_name ?? "",
      storeName: "",
      categoryName: "",
      slug: item.slug ?? "",
      basePriceUnit: price,
      productDiscountUnit: 0,
      finalPriceUnit: price,
      lineBaseSubtotal: price * qty,
      lineProductDiscountTotal: 0,
      lineSubtotal: price * qty,
      activeProductDiscount: null,
      qty,
      image: item.image ?? "",
      isSelected: item.is_selected !== false,
      stock: Number(item.stock ?? 99),
    };
  });
});

// Vouchers
const availableVouchers = computed(() => {
  return (props.available_vouchers as any[]) ?? [];
});

const appliedVouchers = computed(() => {
  if (isAuthenticated.value) {
    return (props.applied_vouchers as any[]) ?? [];
  }
  return guestAppliedVouchers.value;
});

const voucherError = computed(() => {
  return localVoucherError.value || (page.props.errors as any)?.code || "";
});

function isVoucherApplied(code: string) {
  const normalizedCode = String(code || "").toUpperCase();
  return appliedVouchers.value.some(
    (voucher: any) =>
      String(voucher.code || "").toUpperCase() === normalizedCode,
  );
}

// Selection
const isAllSelected = computed(() => {
  if (displayItems.value.length === 0) return false;
  return displayItems.value.every((item: any) => item.isSelected);
});

const selectedItemsCount = computed(() => {
  if (isAuthenticated.value && props.cart_summary) {
    return Number((props.cart_summary as any).selected_count ?? 0);
  }
  if (!isAuthenticated.value && guestSummary.value) {
    return Number(guestSummary.value.selected_count ?? 0);
  }
  return displayItems.value.filter((item: any) => item.isSelected).length;
});

// Summary
const orderSummary = computed(() => {
  const sourceSummary: any = isAuthenticated.value
    ? props.cart_summary
    : guestSummary.value;

  if (sourceSummary) {
    return {
      subtotalBeforeDiscount: Number(
        sourceSummary.subtotal_before_discount ?? 0,
      ),
      productDiscountTotal: Number(sourceSummary.product_discount_total ?? 0),
      subtotalAfterProductDiscount: Number(
        sourceSummary.subtotal_after_product_discount ?? 0,
      ),
      voucherDiscountTotal: Number(sourceSummary.voucher_discount_total ?? 0),
      totalDiscount: Number(sourceSummary.total_discount ?? 0),
      grandTotal: Number(sourceSummary.grand_total ?? 0),
    };
  }

  const subtotal = displayItems.value
    .filter((item: any) => item.isSelected)
    .reduce((sum: number, item: any) => sum + item.lineSubtotal, 0);

  return {
    subtotalBeforeDiscount: subtotal,
    productDiscountTotal: 0,
    subtotalAfterProductDiscount: subtotal,
    voucherDiscountTotal: 0,
    totalDiscount: 0,
    grandTotal: subtotal,
  };
});

// Actions
function incrementQty(item: any) {
  resetGuestCalculation();
  updateQty(item, item.qty + 1);
}

function decrementQty(item: any) {
  if (item.qty > 1) {
    resetGuestCalculation();
    updateQty(item, item.qty - 1);
  }
}

function toggleSelect(item: any) {
  resetGuestCalculation();
  handleToggleSelect(item);
}

function toggleSelectAll() {
  resetGuestCalculation();
  const nextState = !isAllSelected.value;
  setAllSelected(displayItems.value, nextState);
}

async function removeItem(item: any) {
  const result = await Swal.fire({
    icon: "warning",
    title: "Remove Item?",
    text: `Remove ${item.name} from your cart?`,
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

  resetGuestCalculation();
  handleRemoveItem(item);
  if (!isAuthenticated.value && localCart.value.length === 0) {
    guestAppliedVouchers.value = [];
  }
}

async function clearCart() {
  if (displayItems.value.length === 0) return;

  const result = await Swal.fire({
    icon: "warning",
    title: "Clear Cart?",
    text: "Remove all items and applied vouchers from your cart?",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonText: "Yes, clear",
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

  handleClearCart();
  if (!isAuthenticated.value) {
    guestCalculatedItems.value = [];
    guestAppliedVouchers.value = [];
    guestSummary.value = null;
  }
}

function applyVoucherByCode(code: string) {
  const trimmedCode = String(code || "").trim();
  if (isAuthenticated.value && !trimmedCode) {
    localVoucherError.value = "Kode voucher tidak boleh kosong.";
    return;
  }

  localVoucherError.value = "";
  isApplyingVoucher.value = true;

  handleApplyVoucher(trimmedCode, {
    onSuccess: (calculatedData: any) => {
      voucherCode.value = "";
      if (!isAuthenticated.value && calculatedData) {
        guestCalculatedItems.value = calculatedData.items ?? [];
        guestAppliedVouchers.value = calculatedData.applied_vouchers ?? [];
        guestSummary.value = calculatedData.summary ?? null;
      }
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

function submitVoucher() {
  applyVoucherByCode(voucherCode.value);
}

async function removeAppliedVoucher(voucher: any) {
  const result = await Swal.fire({
    icon: "warning",
    title: "Remove Voucher?",
    text: `Remove voucher ${voucher.code} from your cart?`,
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
  handleRemoveVoucher(voucher, {
    onSuccess: (calculatedData: any) => {
      if (!isAuthenticated.value && calculatedData) {
        guestCalculatedItems.value = calculatedData.items ?? [];
        guestAppliedVouchers.value = calculatedData.applied_vouchers ?? [];
        guestSummary.value = calculatedData.summary ?? null;
      }
    },
  });
}
</script>
