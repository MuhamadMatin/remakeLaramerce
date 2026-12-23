<template>
  <!-- Navbar -->
  <header class="bg-white border-b border-gray-200 sticky top-0 z-50 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 md:px-6 lg:px-8">
      <div
        class="flex flex-wrap items-center gap-y-2 py-2 md:flex-nowrap md:h-16"
      >
        <!-- Logo -->
        <Link href="/" class="flex-shrink-0 flex items-center gap-2 order-1">
          <Icon icon="lucide:store" class="w-8 h-8 text-gray-900" />
          <p class="text-gray-900 font-bold text-lg md:text-xl tracking-tight">
            Store
          </p>
        </Link>

        <!-- Search -->
        <div class="relative w-full order-3 md:mx-16 md:order-2 lg:mx-24">
          <input
            type="text"
            v-model="searchInput"
            placeholder="Search products..."
            class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-transparent bg-gray-50"
            @input="handleSearch"
          />
          <span class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400">
            <Icon icon="lucide:search" class="w-4 h-4" />
          </span>
        </div>

        <!-- Actions -->
        <div
          class="w-fit flex items-center gap-3 md:gap-4 ml-auto order-2 md:order-3"
        >
          <!-- Guest login -->
          <Link
            v-if="!authUser"
            href="/login"
            aria-label="Sign in"
            class="text-sm font-medium transition-colors inline-flex items-center justify-center p-1"
            :class="
              $page.url.startsWith('/login')
                ? 'text-gray-900 font-semibold'
                : 'text-gray-700 hover:text-gray-900'
            "
          >
            <Icon icon="carbon:login" class="w-6 h-6" />
          </Link>

          <!-- Customer profile -->
          <div v-else-if="isCustomer" class="flex items-center gap-2 md:gap-3">
            <Link
              href="/dashboard/profile"
              aria-label="Profile"
              class="text-sm font-medium transition-colors inline-flex items-center justify-center p-1"
              :class="
                $page.url.startsWith('/dashboard/profile')
                  ? 'text-gray-900 font-semibold'
                  : 'text-gray-700 hover:text-gray-900'
              "
            >
              <Icon icon="lucide:user" class="w-6 h-6" />
            </Link>

            <Link
              href="/logout"
              method="post"
              as="button"
              aria-label="Sign out"
              class="inline-flex items-center justify-center p-1.5 rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
            >
              <Icon icon="lucide:log-out" class="w-5 h-5" />
            </Link>
          </div>

          <!-- Dashboard home -->
          <Link
            v-else
            href="/dashboard"
            aria-label="Dashboard"
            class="text-sm font-medium transition-colors inline-flex items-center justify-center p-1"
            :class="
              $page.url.startsWith('/dashboard')
                ? 'text-gray-900 font-semibold'
                : 'text-gray-700 hover:text-gray-900'
            "
          >
            <Icon icon="akar-icons:home-alt1" class="w-6 h-6" />
          </Link>

          <!-- Checkout history -->
          <Link
            v-if="authUser"
            href="/checkout/history"
            aria-label="Checkout History"
            title="Checkout History"
            class="transition-colors inline-flex items-center justify-center p-1"
            :class="
              $page.url.startsWith('/checkout/history')
                ? 'text-gray-900 font-semibold'
                : 'text-gray-700 hover:text-gray-900'
            "
          >
            <Icon icon="lucide:receipt-text" class="w-6 h-6" />
          </Link>

          <!-- Cart -->
          <Link
            href="/cart"
            aria-label="Cart"
            class="relative transition-colors inline-flex items-center justify-center p-1"
            :class="
              $page.url.startsWith('/cart')
                ? 'text-gray-900 font-semibold'
                : 'text-gray-700 hover:text-gray-900'
            "
          >
            <Icon icon="lucide:shopping-cart" class="w-6 h-6" />
            <p
              v-if="cartCount > 0"
              class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full w-4 h-4 flex items-center justify-center font-bold"
            >
              {{ cartCount }}
            </p>
          </Link>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
import { ref, onMounted } from "vue";
import { Icon } from "@iconify/vue";
import { Link } from "@inertiajs/vue3";
import debounce from "../../debounce.js";
import { searchProducts } from "../../useSearch.js";
import { useCart } from "../../useCart.js";
import { usePermission } from "../../usePermission.js";

// State
const { cartCount, syncCart } = useCart();
const { authUser, isCustomer } = usePermission();
const searchInput = ref("");

// Lifecycle
onMounted(() => {
  syncCart();
});

// Search
const handleSearch = debounce(() => {
  searchProducts.value = searchInput.value;
}, 500);
</script>
