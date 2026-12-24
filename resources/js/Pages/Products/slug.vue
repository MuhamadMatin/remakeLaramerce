<template>
  <div class="min-h-screen bg-gray-50 font-sans">
    <!-- Navbar -->
    <Navbar />

    <!-- Main -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 lg:py-10">
      <!-- Breadcrumb -->
      <Breadcrumb :items="breadcrumbItems" />

      <!-- Detail -->
      <div
        class="rounded-2xl border border-gray-100 bg-white p-4 shadow-sm md:p-6 lg:p-10"
      >
        <div class="grid grid-cols-1 gap-8 md:grid-cols-2 lg:gap-12">
          <!-- Gallery -->
          <div class="flex flex-col">
            <!-- Main image -->
            <div
              class="mb-4 flex aspect-square w-full items-center justify-center overflow-hidden rounded-xl border border-gray-100 bg-gray-100"
            >
              <ZoomImg
                v-if="selectedImage && !mainImageError"
                :src="selectedImage"
                :alt="product.name"
                class="h-full w-full object-cover"
                zoom-type="move"
                trigger="click"
                @error="mainImageError = true"
              />
              <div
                v-else
                class="flex flex-col items-center justify-center gap-2 text-gray-400"
              >
                <Icon icon="lucide:package" class="h-14 w-14 text-gray-300" />
                <p class="text-sm">No Image Available</p>
              </div>
            </div>

            <!-- Thumbnails -->
            <div
              v-if="
                selectedVariant?.images && selectedVariant.images.length > 1
              "
              class="flex items-center gap-3 overflow-x-auto pb-2"
            >
              <button
                v-for="(img, id) in selectedVariant.images"
                :key="id"
                type="button"
                @click="selectedImage = resolveImageUrl(img.image_path)"
                class="relative h-16 w-16 shrink-0 cursor-pointer overflow-hidden rounded-lg bg-gray-100 transition-all md:h-20 md:w-20"
                :class="
                  selectedImage === resolveImageUrl(img.image_path)
                    ? 'border-2 border-gray-900 shadow-sm'
                    : 'border border-gray-200 opacity-75 hover:border-gray-300 hover:opacity-100'
                "
              >
                <img
                  v-if="img.image_path && !failedThumbnails[id]"
                  :src="resolveImageUrl(img.image_path)"
                  :alt="`${product.name} thumbnail ${id + 1}`"
                  class="h-full w-full object-cover"
                  @error="markThumbnailFailed(id)"
                />
                <div
                  v-else
                  class="flex h-full w-full items-center justify-center text-gray-400"
                >
                  <Icon icon="lucide:package" class="h-6 w-6 text-gray-300" />
                </div>
              </button>
            </div>
          </div>

          <div class="flex flex-col justify-start">
            <!-- Title -->
            <h1
              class="mb-3 text-2xl leading-tight font-bold text-gray-900 md:text-3xl"
            >
              {{ product.name }}
            </h1>

            <!-- Price -->
            <div class="mb-4 flex flex-wrap items-center gap-2.5">
              <template v-if="hasPrice">
                <span class="text-2xl font-bold text-gray-900 md:text-3xl">
                  {{ formatCurrency(finalPrice) }}
                </span>
                <span
                  v-if="hasDiscount"
                  class="text-base text-gray-400 line-through md:text-lg"
                >
                  {{ formatCurrency(basePrice) }}
                </span>
                <span
                  v-if="hasDiscount"
                  class="rounded bg-red-500 px-2 py-0.5 text-xs font-bold text-white md:text-sm"
                >
                  {{ discountBadgeLabel }}
                </span>
              </template>
              <span
                v-else
                class="text-lg font-medium text-gray-400 md:text-xl"
              >
                Price unavailable
              </span>
            </div>

            <!-- Divider -->
            <div class="my-2 border-t border-gray-100"></div>

            <!-- Description -->
            <p class="mb-6 text-sm leading-relaxed text-gray-600 md:text-base">
              {{ product.description }}
            </p>

            <!-- Variants -->
            <div class="mb-6">
              <label class="mb-2 block text-sm font-semibold text-gray-700">
                Variant:
              </label>
              <div
                v-if="product.variants && product.variants.length > 0"
                class="flex max-h-52 flex-wrap gap-2 overflow-auto"
              >
                <button
                  v-for="(variant, idx) in product.variants"
                  :key="variant.id_product_variant"
                  type="button"
                  @click="selectVariant(variant)"
                  class="cursor-pointer rounded-lg border px-3 py-1.5 text-sm font-medium transition-colors"
                  :class="
                    selectedVariant?.id_product_variant ===
                    variant.id_product_variant
                      ? 'border-gray-900 bg-gray-900 text-white shadow-xs'
                      : 'border-gray-200 bg-white text-gray-700 hover:bg-gray-50'
                  "
                >
                  {{
                    variant.name ||
                    variant.color ||
                    variant.size ||
                    `Variant ${idx + 1}`
                  }}
                </button>
              </div>
              <p v-else class="text-sm text-gray-400">
                No variants available
              </p>
            </div>

            <p class="mb-4 block text-sm font-semibold text-gray-700">
              Available: {{ maxStock }}
            </p>

            <!-- Quantity -->
            <div class="mb-6 flex items-center gap-4">
              <div
                class="flex items-center overflow-hidden rounded-lg border border-gray-200 bg-white shadow-xs"
              >
                <button
                  type="button"
                  @click="decrementQty"
                  class="flex h-10 w-10 cursor-pointer items-center justify-center text-gray-600 transition-colors hover:bg-gray-100 active:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-40"
                  :disabled="quantity <= 1 || !inStock"
                >
                  <Icon icon="lucide:minus" class="h-4 w-4" />
                </button>

                <p
                  class="w-12 text-center text-sm font-semibold text-gray-900 select-none"
                >
                  {{ inStock ? quantity : 0 }}
                </p>

                <button
                  type="button"
                  @click="incrementQty"
                  class="flex h-10 w-10 cursor-pointer items-center justify-center text-gray-600 transition-colors hover:bg-gray-100 active:bg-gray-200 disabled:cursor-not-allowed disabled:opacity-40"
                  :disabled="quantity >= maxStock || !inStock"
                >
                  <Icon icon="lucide:plus" class="h-4 w-4" />
                </button>
              </div>
            </div>

            <!-- Action -->
            <div class="mb-6 flex flex-col gap-2 md:flex-row">
              <button
                type="button"
                @click="buyNow"
                :disabled="!inStock || isBuyingNow"
                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl border-gray-800 px-6 py-3.5 font-semibold text-gray-800 shadow-sm transition-all duration-150 hover:bg-gray-100 disabled:cursor-not-allowed disabled:bg-gray-300 disabled:shadow-none"
              >
                <Icon icon="lucide:zap" class="h-5 w-5" />
                <p>{{ isBuyingNow ? "Processing..." : inStock ? "Buy Now" : "Out of Stock" }}</p>
              </button>
              <button
                type="button"
                @click="addToCart"
                :disabled="!inStock"
                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-gray-900 px-6 py-3.5 font-semibold text-white shadow-sm transition-all duration-150 hover:bg-gray-700 active:bg-black disabled:cursor-not-allowed disabled:bg-gray-300 disabled:shadow-none"
              >
                <Icon icon="lucide:shopping-cart" class="h-5 w-5" />
                <p>{{ inStock ? "Add Cart" : "Out of Stock" }}</p>
              </button>
            </div>

            <div class="space-y-2 border-t border-gray-100 pt-4">
              <div class="flex items-center justify-between text-sm">
                <p class="font-medium text-gray-500">SKU:</p>
                <p class="font-mono text-gray-700">
                  {{ selectedVariant?.sku || "-" }}
                </p>
              </div>
              <div class="flex items-center justify-between text-sm">
                <p class="font-medium text-gray-500">Category:</p>
                <p class="font-medium text-gray-900">
                  {{ product.category?.name || "-" }}
                </p>
              </div>
              <div class="flex items-center justify-between text-sm">
                <p class="font-medium text-gray-500">Store:</p>
                <p class="font-medium text-gray-900">
                  {{ product.store?.name || "-" }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Description & Reviews -->
      <section class="mt-8 sm:mt-10 lg:mt-12">
        <div
          class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden"
        >
          <!-- Tab Headers -->
          <div
            class="border-b border-gray-200 px-4 sm:px-6 lg:px-8 flex gap-6 sm:gap-8"
          >
            <button
              type="button"
              @click="activeTab = 'description'"
              class="py-4 text-sm sm:text-base font-semibold transition-colors cursor-pointer border-b-2 -mb-px"
              :class="
                activeTab === 'description'
                  ? 'border-gray-900 text-gray-900'
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              "
            >
              Description
            </button>
            <button
              type="button"
              @click="activeTab = 'reviews'"
              class="py-4 text-sm sm:text-base font-semibold transition-colors cursor-pointer border-b-2 -mb-px"
              :class="
                activeTab === 'reviews'
                  ? 'border-gray-900 text-gray-900'
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              "
            >
              Reviews (0)
            </button>
          </div>

          <!-- Tab Content -->
          <div class="p-5 sm:p-6 lg:p-8">
            <div
              v-show="activeTab === 'description'"
              class="text-sm sm:text-base text-gray-600 leading-relaxed space-y-4"
            >
              <p>
                {{
                  product.description ||
                  "No description available for this product."
                }}
              </p>
            </div>

            <div
              v-show="activeTab === 'reviews'"
              class="text-center py-8 text-gray-500"
            >
              <Icon
                icon="lucide:message-square"
                class="w-10 h-10 text-gray-300 mx-auto mb-2"
              />
              <p class="font-medium text-gray-700">No reviews yet</p>
              <p class="text-xs sm:text-sm text-gray-400 mt-1">
                Be the first to review this product!
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- Related Products -->
      <section class="mt-10 sm:mt-14 lg:mt-16">
        <h2 class="text-xl sm:text-2xl font-bold text-gray-900 mb-6">
          Related Products
        </h2>

        <div
          v-if="related_products && related_products.length > 0"
          class="grid grid-cols-1 gap-4 md:grid-cols-3 md:gap-6 lg:grid-cols-4"
        >
          <Card
            v-for="relProduct in related_products"
            :key="relProduct.id_product"
            :product="relProduct"
            @addToCart="addRelatedToCart"
          />
        </div>
        <div
          v-else
          class="text-center py-8 text-gray-400 bg-white rounded-xl border border-gray-100"
        >
          <p class="text-sm">No related products found.</p>
        </div>
      </section>
    </main>

    <!-- Footer -->
    <Footer />
  </div>
</template>

<script setup lang="ts">
import { Icon } from "@iconify/vue";
import { ZoomImg } from "vue3-zoomer";
import { ref, computed, watch } from "vue";
import { router } from "@inertiajs/vue3";
import Swal from "sweetalert2";
import Navbar from "../Components/navbar.vue";
import Footer from "../Components/footer.vue";
import Breadcrumb from "../Components/breadcrumb.vue";
import Card from "../Components/card.vue";
import { useCart } from "../../useCart.js";
import { formatCurrency, formatDiscountBadge } from "../../formatCurrency.js";
import { resolveImageUrl } from "../../resolveImageUrl.js";

const { addToCart: handleAddToCart } = useCart();

// Props
const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
  related_products: {
    type: Array,
    default: () => [],
  },
});

// State
const selectedVariant = ref(props.product?.variants?.[0] ?? null);
const mainImageError = ref(false);
const failedThumbnails = ref<Record<number, boolean>>({});

const primaryImage = (variant: any) => {
  const images = variant?.images ?? [];
  const primaryRecord = images.find((img: any) => Boolean(img?.is_primary));
  return resolveImageUrl(primaryRecord?.image_path ?? "");
};

const selectedImage = ref(primaryImage(selectedVariant.value));
const quantity = ref(1);
const isBuyingNow = ref(false);
const activeTab = ref<"description" | "reviews">("description");

// Watch
watch(
  () => props.product,
  (nextProduct) => {
    selectedVariant.value = nextProduct?.variants?.[0] ?? null;
  },
);

watch(selectedVariant, (newVariant) => {
  selectedImage.value = primaryImage(newVariant);
  mainImageError.value = false;
  failedThumbnails.value = {};
});

watch(selectedImage, () => {
  mainImageError.value = false;
});

// Computed
const breadcrumbItems = computed(() => {
  const items: Array<{ label: string; href?: string }> = [
    { label: "Home", href: "/" },
    { label: "Shop", href: "/products" },
  ];

  if (props.product?.category?.name) {
    items.push({
      label: props.product.category.name,
      href: `/products?category=${props.product.category.slug}`,
    });
  }

  items.push({ label: props.product?.name ?? "Product" });
  return items;
});

const hasPrice = computed(() => {
  return (
    selectedVariant.value?.price !== null &&
    selectedVariant.value?.price !== undefined
  );
});

const discountAmount = computed(() => {
  return Number(selectedVariant.value?.discount_amount ?? 0);
});

const activeDiscount = computed(() => {
  return selectedVariant.value?.active_discount ?? null;
});

const hasDiscount = computed(() => {
  return discountAmount.value > 0 && Boolean(activeDiscount.value);
});

const discountBadgeLabel = computed(() => {
  if (!hasDiscount.value) {
    return "";
  }
  return formatDiscountBadge(activeDiscount.value, discountAmount.value);
});

const basePrice = computed(() => {
  return Number(
    selectedVariant.value?.base_price ?? selectedVariant.value?.price ?? 0,
  );
});

const finalPrice = computed(() => {
  return Number(
    selectedVariant.value?.final_price ?? selectedVariant.value?.price ?? 0,
  );
});

const inStock = computed(() => {
  return (selectedVariant.value?.stock ?? 0) > 0;
});

const maxStock = computed(() => {
  return selectedVariant.value?.stock ?? 0;
});

// Methods
function markThumbnailFailed(index: number) {
  failedThumbnails.value = { ...failedThumbnails.value, [index]: true };
}

function selectVariant(variant: any) {
  selectedVariant.value = variant;
  quantity.value = 1;
}

function incrementQty() {
  if (quantity.value < maxStock.value) {
    quantity.value++;
  }
}

function decrementQty() {
  if (quantity.value > 1) {
    quantity.value--;
  }
}

function addToCart() {
  handleAddToCart(props.product, selectedVariant.value, quantity.value);
}

function buyNow() {
  if (!selectedVariant.value?.id_product_variant || !inStock.value || isBuyingNow.value) {
    return;
  }

  isBuyingNow.value = true;
  router.post(
    "/checkout/buy-now",
    {
      product_variant_id: selectedVariant.value.id_product_variant,
      qty: quantity.value,
    },
    {
      onError: (errors: any) => {
        const firstError =
          errors?.product_variant_id ||
          errors?.qty ||
          Object.values(errors || {})[0] ||
          "Gagal memproses Buy Now.";

        Swal.fire({
          icon: "error",
          title: "Gagal Buy Now",
          text: String(firstError),
          confirmButtonColor: "#111827",
        });
      },
      onFinish: () => {
        isBuyingNow.value = false;
      },
    },
  );
}

function addRelatedToCart(relProduct: any) {
  handleAddToCart(relProduct, relProduct.variants?.[0], 1);
}
</script>
