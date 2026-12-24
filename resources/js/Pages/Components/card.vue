<template>
  <div
    class="flex flex-col overflow-hidden rounded-lg border border-subtle oled:border-strong bg-surface shadow-sm transition-shadow duration-200 hover:shadow-md"
  >
    <!-- Image -->
    <div
      class="relative flex h-48 w-full items-center justify-center overflow-hidden border-b border-subtle oled:border-strong bg-elevated"
    >
      <img
        v-if="primaryImage && !imageError"
        :src="primaryImage"
        :alt="product.name"
        class="h-full w-full object-cover transition-transform duration-300"
        @error="imageError = true"
      />
      <div
        v-else
        class="flex flex-col items-center justify-center gap-1 text-ink-subtle"
      >
        <Icon icon="lucide:package" class="h-10 w-10 text-ink-subtle" />
        <p class="text-xs">No Image</p>
      </div>

      <!-- Badges -->
      <div class="absolute top-2 left-2 flex flex-col gap-1">
        <p
          v-if="product.is_featured ?? product.featured"
          class="w-fit rounded bg-highlight-solid px-1.5 py-0.5 text-xs font-bold text-highlight-ink"
        >
          Featured
        </p>
        <p
          v-if="hasDiscount"
          class="w-fit rounded bg-danger-solid px-1.5 py-0.5 text-xs font-bold text-danger-ink"
        >
          {{ discountBadgeLabel }}
        </p>
      </div>

      <!-- Stock -->
      <div v-if="!inStock" class="absolute top-2 right-2">
        <p
          class="rounded bg-overlay px-2 py-1 text-xs font-semibold text-overlay-ink"
        >
          Out of Stock
        </p>
      </div>
    </div>

    <!-- Info -->
    <div class="flex flex-1 flex-col p-3 md:p-4">
      <p class="mb-1 text-xs text-ink-muted">
        {{ product.category?.name ?? "Uncategorized" }}
      </p>

      <Link
        :href="`/products/${product.slug}`"
        class="mb-2 text-sm leading-snug font-semibold text-ink transition-colors hover:text-ink-label md:text-base"
      >
        {{ product.name }}
      </Link>

      <!-- Rating -->
      <div v-if="product.rating" class="mb-2 flex items-center gap-1">
        <div class="flex">
          <span
            v-for="star in 5"
            :key="star"
            class="text-sm"
            :class="
              star <= product.rating ? 'text-highlight' : 'text-ink-subtle'
            "
          >
            ★
          </span>
        </div>
        <p v-if="product.reviewCount" class="text-xs text-ink-muted">
          ({{ product.reviewCount }})
        </p>
      </div>

      <!-- Price -->
      <div class="mt-auto mb-3 flex flex-wrap items-baseline gap-2">
        <template v-if="hasPrice">
          <p class="text-base font-bold text-ink md:text-lg">
            {{ formatCurrency(finalPrice) }}
          </p>
          <p v-if="hasDiscount" class="text-xs text-ink-subtle line-through">
            {{ formatCurrency(basePrice) }}
          </p>
        </template>
        <p v-else class="text-sm font-medium text-ink-subtle">
          Price unavailable
        </p>
      </div>

      <!-- Action -->
      <button
        v-if="inStock"
        @click="$emit('addToCart', product)"
        class="w-full cursor-pointer rounded bg-primary py-2 text-sm font-semibold text-primary-ink transition-colors duration-150 hover:bg-primary-hover active:bg-primary-active md:py-2.5"
      >
        Add to Cart
      </button>
      <button
        v-else
        disabled
        class="w-full cursor-not-allowed rounded bg-disabled py-2 text-sm font-semibold text-ink-muted md:py-2.5"
      >
        Out of Stock
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import { Link } from "@inertiajs/vue3";
import { formatCurrency, formatDiscountBadge } from "../../formatCurrency.js";
import { resolveImageUrl } from "../../resolveImageUrl.js";

// Props
const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
});

defineEmits({
  addToCart: null,
});

// State
const imageError = ref(false);

// Computed
const activeVariant = computed(() => {
  return props.product?.variants?.[0] ?? null;
});

const primaryImage = computed(() => {
  const images = activeVariant.value?.images ?? [];
  const primaryRecord = images.find((image: any) => Boolean(image?.is_primary));
  return resolveImageUrl(primaryRecord?.image_path ?? "");
});

const hasPrice = computed(() => {
  return (
    activeVariant.value?.price !== null &&
    activeVariant.value?.price !== undefined
  );
});

const discountAmount = computed(() => {
  return Number(activeVariant.value?.discount_amount ?? 0);
});

const activeDiscount = computed(() => {
  return activeVariant.value?.active_discount ?? null;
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
    activeVariant.value?.base_price ?? activeVariant.value?.price ?? 0,
  );
});

const finalPrice = computed(() => {
  return Number(
    activeVariant.value?.final_price ?? activeVariant.value?.price ?? 0,
  );
});

const inStock = computed(() => {
  return (
    Boolean(activeVariant.value) && Number(activeVariant.value.stock ?? 0) > 0
  );
});

// Watch
watch(primaryImage, () => {
  imageError.value = false;
});
</script>
