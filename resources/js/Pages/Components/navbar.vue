<template>
  <!-- Navbar -->
  <header class="bg-surface border-b border-strong sticky top-0 z-50 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 md:px-6 lg:px-8">
      <div
        class="flex flex-wrap items-center gap-y-2 py-2 md:flex-nowrap md:h-16"
      >
        <!-- Logo -->
        <Link href="/" class="flex-shrink-0 flex items-center gap-2 order-1">
          <Icon icon="lucide:store" class="w-8 h-8 text-ink" />
          <p class="text-ink font-bold text-lg md:text-xl tracking-tight">
            Store
          </p>
        </Link>

        <!-- Search -->
        <div class="relative w-full order-3 md:mx-16 md:order-2 lg:mx-24">
          <input
            type="text"
            v-model="searchInput"
            placeholder="Search products..."
            class="w-full pl-10 pr-4 py-2 border border-input rounded-md text-sm text-ink placeholder-subtle focus:outline-none focus:ring-2 focus:ring-focus focus:border-transparent bg-input"
            @input="handleSearch"
          />
          <span class="absolute left-3 top-1/2 -translate-y-1/2 text-ink-subtle">
            <Icon icon="lucide:search" class="w-4 h-4" />
          </span>
        </div>

        <!-- Actions -->
        <div
          class="w-fit flex items-center gap-3 md:gap-4 ml-auto order-2 md:order-3"
        >
          <!-- Theme switcher -->
          <button
            type="button"
            @click="cycleTheme"
            :aria-label="`Theme: ${currentThemeOption.label} (switch to ${nextThemeOption.label})`"
            :title="`Theme: ${currentThemeOption.label} (click for ${nextThemeOption.label})`"
            class="inline-flex items-center justify-center p-1.5 rounded-lg text-ink-label hover:text-ink hover:bg-hover transition-colors cursor-pointer"
          >
            <Icon :icon="currentThemeOption.icon" class="w-5 h-5" />
          </button>

          <!-- Guest login -->
          <Link
            v-if="!authUser"
            href="/login"
            aria-label="Sign in"
            class="text-sm font-medium transition-colors inline-flex items-center justify-center p-1"
            :class="
              $page.url.startsWith('/login')
                ? 'text-ink font-semibold'
                : 'text-ink-label hover:text-ink'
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
                  ? 'text-ink font-semibold'
                  : 'text-ink-label hover:text-ink'
              "
            >
              <Icon icon="lucide:user" class="w-6 h-6" />
            </Link>

            <Link
              href="/logout"
              method="post"
              as="button"
              aria-label="Sign out"
              class="inline-flex items-center justify-center p-1.5 rounded-lg text-ink-muted hover:text-danger hover:bg-danger-surface transition-colors cursor-pointer"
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
                ? 'text-ink font-semibold'
                : 'text-ink-label hover:text-ink'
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
                ? 'text-ink font-semibold'
                : 'text-ink-label hover:text-ink'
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
                ? 'text-ink font-semibold'
                : 'text-ink-label hover:text-ink'
            "
          >
            <Icon icon="lucide:shopping-cart" class="w-6 h-6" />
            <p
              v-if="cartCount > 0"
              class="absolute -top-1 -right-1 bg-danger-solid text-danger-ink text-xs rounded-full w-4 h-4 flex items-center justify-center font-bold"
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
import { useTheme } from "../../useTheme.js";

// State
const { cartCount, syncCart } = useCart();
const { authUser, isCustomer } = usePermission();
const { currentThemeOption, nextThemeOption, cycleTheme } = useTheme();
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
