<template>
  <DashboardLayout class="min-h-screen bg-canvas font-sans">
    <!-- Hero Banner -->
    <section
      id="hero-section"
      class="bg-hero text-hero-ink border-b border-subtle oled:border-strong py-14 sm:py-20 lg:py-28 text-center"
    >
      <div class="max-w-3xl mx-auto px-4">
        <h1
          class="text-2xl sm:text-4xl lg:text-5xl font-bold leading-tight mb-3 sm:mb-4"
        >
          Welcome to E-Commerce Store
        </h1>
        <p class="text-hero-muted text-sm sm:text-base lg:text-lg mb-6 sm:mb-8">
          Discover amazing products at unbeatable prices
        </p>
        <Link
          id="shop-now-btn"
          href="/products"
          class="inline-block bg-surface text-ink hover:bg-hover dark:bg-primary dark:text-primary-ink dark:hover:bg-primary-hover oled:bg-primary oled:text-primary-ink oled:hover:bg-primary-hover font-semibold px-6 sm:px-8 py-2.5 sm:py-3 rounded text-sm sm:text-base transition-colors shadow"
        >
          Shop Now
        </Link>
      </div>
    </section>

    <!-- Main -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 lg:py-12">
      <!-- Shop by Category -->
      <section
        id="category-section"
        class="mb-10 sm:mb-12 lg:mb-16 overflow-auto"
      >
        <h2 class="text-xl sm:text-2xl font-bold text-heading mb-4 sm:mb-6">
          Shop by Category
        </h2>

        <div class="flex gap-4 overflow-auto">
          <Link
            v-for="category in categories"
            :key="category.id_category"
            :href="`/products?category=${category.slug}`"
            class="group flex flex-col items-center cursor-pointer"
          >
            <div
              class="w-full aspect-square rounded-md overflow-auto h-28 w-28 md:h-32 md:w-32 lg:h-40 lg:w-40 mb-2 sm:mb-3 transition-transform duration-200 shadow-sm bg-hero border border-subtle oled:border-strong flex items-center justify-center"
            >
              <img
                v-if="category.image_path && !failedCategoryIds[category.id_category]"
                :src="resolveImageUrl(category.image_path)"
                :alt="category.name"
                class="w-full h-full object-cover"
                @error="markCategoryImageFailed(category.id_category)"
              />
              <p v-else class="text-hero-ink font-bold text-3xl sm:text-4xl">
                {{ category.name.charAt(0).toUpperCase() }}
              </p>
            </div>

            <p
              class="text-center text-xs sm:text-sm font-semibold text-ink-strong leading-tight"
            >
              {{ category.name }}
            </p>
            <p class="text-center text-xs text-ink-muted mt-0.5">
              {{ category.products_count }} items
            </p>
          </Link>
        </div>
      </section>

      <!-- Newest Products -->
      <section id="newest-products-section">
        <div class="flex items-center justify-between mb-4 sm:mb-6">
          <h2 class="text-xl sm:text-2xl font-bold text-heading">
            Newest Products
          </h2>
          <Link
            id="view-all-newest-btn"
            href="/products"
            class="text-sm text-ink hover:text-ink-secondary font-medium transition-colors"
          >
            View All →
          </Link>
        </div>

        <div
          class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5"
        >
          <Card
            v-for="product in newest_products"
            :key="product.id_product"
            :product="product"
            @addToCart="addToCart"
          />
        </div>
      </section>

      <!-- Brands -->
      <section class="my-10 md:my-12 lg:my-16">
        <h2 class="mb-4 text-xl font-bold text-heading md:mb-6 md:text-2xl">
          We're Brands
        </h2>

        <div class="flex gap-4 overflow-x-auto overflow-y-hidden">
          <Link
            v-for="brand in brands"
            :key="brand.id_brand"
            :href="`/products?brand=${brand.slug}`"
            class="group flex shrink-0 flex-col items-center cursor-pointer"
          >
            <div
              class="mb-2 flex h-32 w-32 items-center justify-center overflow-hidden rounded-md bg-hero border border-subtle oled:border-strong shadow-sm transition-transform duration-200 "
            >
              <img
                v-if="brand.image_path && !failedBrandIds[brand.id_brand]"
                :src="resolveImageUrl(brand.image_path)"
                :alt="brand.name"
                class="h-full w-full object-cover"
                @error="markBrandImageFailed(brand.id_brand)"
              />
              <p v-else class="text-3xl font-bold text-hero-ink md:text-4xl">
                {{ brand.name.charAt(0).toUpperCase() }}
              </p>
            </div>

            <p
              class="text-center text-xs font-semibold leading-tight text-ink-strong md:text-sm"
            >
              {{ brand.name }}
            </p>
            <p
              v-if="brand.products_count !== undefined"
              class="mt-0.5 text-center text-xs text-ink-muted"
            >
              {{ brand.products_count }} items
            </p>
          </Link>
        </div>
      </section>

      <!-- Featured Products -->
      <section id="featured-products-section" class="mb-10 sm:mb-12 lg:mb-16">
        <div class="flex items-center justify-between mb-4 sm:mb-6">
          <h2 class="text-xl sm:text-2xl font-bold text-heading">
            Featured Products
          </h2>
          <Link
            id="view-all-featured-btn"
            href="/products"
            class="text-sm text-ink hover:text-ink-secondary font-medium transition-colors"
          >
            View All →
          </Link>
        </div>

        <div
          class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5"
        >
          <Card
            v-for="product in featured_products"
            :key="product.id_product"
            :product="product"
            @addToCart="addToCart"
          />
        </div>
      </section>

      <!-- Features -->
      <section
        class="my-12 -mx-4 bg-surface border border-subtle oled:border-strong px-4 py-10 md:-mx-6 md:my-16 md:px-6 md:py-14 lg:my-20 lg:w-full lg:mx-auto lg:rounded-md"
      >
        <div
          class="grid grid-cols-1 gap-8 md:grid-cols-2 md:gap-6 lg:grid-cols-4 lg:gap-8"
        >
          <div class="flex flex-col items-center text-center">
            <Icon
              icon="lucide:truck"
              class="h-8 w-8 text-heading md:h-9 md:w-9"
            />
            <h3
              class="mt-3 text-sm font-semibold text-heading md:mt-4 md:text-base"
            >
              Free World-Wide Shipping
            </h3>
            <p class="mt-1 text-xs text-ink-muted md:mt-1.5 md:text-sm">
              Free shipping on all orders over $100
            </p>
          </div>

          <div class="flex flex-col items-center text-center">
            <Icon
              icon="lucide:rotate-ccw"
              class="h-8 w-8 text-heading md:h-9 md:w-9"
            />
            <h3
              class="mt-3 text-sm font-semibold text-heading md:mt-4 md:text-base"
            >
              Money Back Guarantee
            </h3>
            <p class="mt-1 text-xs text-ink-muted md:mt-1.5 md:text-sm">
              We return money within 30 days
            </p>
          </div>

          <div class="flex flex-col items-center text-center">
            <Icon
              icon="lucide:headset"
              class="h-8 w-8 text-heading md:h-9 md:w-9"
            />
            <h3
              class="mt-3 text-sm font-semibold text-heading md:mt-4 md:text-base"
            >
              24/7 Online Support
            </h3>
            <p class="mt-1 text-xs text-ink-muted md:mt-1.5 md:text-sm">
              Friendly 24/7 customer support
            </p>
          </div>

          <div class="flex flex-col items-center text-center">
            <Icon
              icon="lucide:shield-check"
              class="h-8 w-8 text-heading md:h-9 md:w-9"
            />
            <h3
              class="mt-3 text-sm font-semibold text-heading md:mt-4 md:text-base"
            >
              Secure Online Payments
            </h3>
            <p class="mt-1 text-xs text-ink-muted md:mt-1.5 md:text-sm">
              We possess SSL / Secure Certificate
            </p>
          </div>
        </div>
      </section>
    </main>
  </DashboardLayout>
</template>

<script setup lang="ts">
import { ref } from "vue";
import { Link } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Card from "./Components/card.vue";
import DashboardLayout from "./Layouts/dashboard.vue";
import { useCart } from "../useCart.js";
import { resolveImageUrl } from "../resolveImageUrl.js";

const { addToCart: handleAddToCart } = useCart();

// State
const failedBrandIds = ref<Record<string, boolean>>({});
const failedCategoryIds = ref<Record<string, boolean>>({});

// Props
defineProps({
  categories: {
    type: Array,
    default: () => [],
  },
  featured_products: {
    type: Array,
    default: () => [],
  },
  newest_products: {
    type: Array,
    default: () => [],
  },
  brands: {
    type: Array,
    default: () => [],
  },
});

function markBrandImageFailed(brandId: string) {
  failedBrandIds.value = { ...failedBrandIds.value, [brandId]: true };
}

function markCategoryImageFailed(categoryId: string) {
  failedCategoryIds.value = { ...failedCategoryIds.value, [categoryId]: true };
}

function addToCart(product: any) {
  handleAddToCart(product);
}
</script>
