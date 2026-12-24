<template>
  <footer class="bg-surface border-t border-subtle">
    <!-- Main -->
    <div
      class="max-w-7xl mx-auto px-4 md:px-6 lg:px-8 pt-12 md:pt-16 pb-8 md:pb-12"
    >
      <div class="flex flex-col lg:flex-row lg:gap-16 xl:gap-24">
        <!-- Brand -->
        <div class="flex-shrink-0 w-full lg:w-72 xl:w-80 mb-12 lg:mb-0">
          <!-- Logo -->
          <div class="mb-4">
            <Icon icon="lucide:store" class="w-10 h-10 text-ink" />
          </div>

          <!-- Tagline -->
          <p
            class="text-ink font-semibold text-base md:text-lg leading-snug mb-6 max-w-xs"
          >
            E-Commerce Store is the most productive way to shop for amazing
            products at unbeatable prices.
          </p>

          <!-- Newsletter -->
          <form @submit.prevent="subscribeNewsletter" class="mb-6">
            <!-- Name -->
            <div class="flex gap-2 mb-2">
              <input
                type="text"
                placeholder="First name"
                class="flex-1 min-w-0 border border-input bg-input text-ink placeholder-subtle rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-focus focus:border-transparent"
              />
              <input
                type="text"
                placeholder="Last name"
                class="flex-1 min-w-0 border border-input bg-input text-ink placeholder-subtle rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-focus focus:border-transparent"
              />
            </div>
            <!-- Email -->
            <input
              type="email"
              v-model="newsletterEmail"
              placeholder="Email address"
              class="w-full border border-input bg-input text-ink placeholder-subtle rounded px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-focus focus:border-transparent mb-2"
            />
            <!-- Submit -->
            <button
              type="submit"
              class="w-full bg-primary hover:bg-primary-hover active:bg-primary-active text-primary-ink font-medium py-2.5 rounded text-sm transition-colors duration-150 hover:cursor-pointer"
            >
              Stay updated
            </button>
            <p class="text-xs text-ink-muted mt-2 leading-relaxed">
              By submitting this form, you agree to our
              <a href="/terms" class="underline hover:text-ink">terms</a>.
              You can opt-out anytime.
            </p>
          </form>

          <!-- Social -->
          <div class="flex items-center gap-5">
            <a
              href="https://github.com"
              target="_blank"
              rel="noopener"
              class="text-ink-muted hover:text-ink transition-colors"
              aria-label="GitHub"
            >
              <Icon icon="mdi:github" class="w-6 h-6" />
            </a>
            <a
              href="https://x.com"
              target="_blank"
              rel="noopener"
              class="text-ink-muted hover:text-ink transition-colors"
              aria-label="X (Twitter)"
            >
              <Icon icon="ri:twitter-x-fill" class="w-5 h-5" />
            </a>
            <a
              href="https://youtube.com"
              target="_blank"
              rel="noopener"
              class="text-ink-muted hover:text-ink transition-colors"
              aria-label="YouTube"
            >
              <Icon icon="mdi:youtube" class="w-6 h-6" />
            </a>
            <a
              href="https://discord.com"
              target="_blank"
              rel="noopener"
              class="text-ink-muted hover:text-ink transition-colors"
              aria-label="Discord"
            >
              <Icon icon="ic:baseline-discord" class="w-6 h-6" />
            </a>
          </div>
        </div>

        <!-- Links -->
        <div
          class="flex-1 grid grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-10 lg:gap-x-8"
        >
          <!-- Categories -->
          <div>
            <h3
              class="text-xs font-semibold text-heading uppercase tracking-widest mb-4"
            >
              Categories
            </h3>
            <ul class="space-y-3">
              <li v-for="link in footerLinks.categories" :key="link.label">
                <a
                  :href="link.href"
                  class="text-sm text-ink-muted hover:text-ink transition-colors"
                >
                  {{ link.label }}
                </a>
              </li>
            </ul>
          </div>

          <!-- Customer Service -->
          <div>
            <h3
              class="text-xs font-semibold text-heading uppercase tracking-widest mb-4"
            >
              Customer Service
            </h3>
            <ul class="space-y-3">
              <li v-for="link in footerLinks.customerService" :key="link.label">
                <a
                  :href="link.href"
                  class="text-sm text-ink-muted hover:text-ink transition-colors"
                >
                  {{ link.label }}
                </a>
              </li>
            </ul>
          </div>

          <!-- Resources -->
          <div>
            <h3
              class="text-xs font-semibold text-heading uppercase tracking-widest mb-4"
            >
              Resources
            </h3>
            <ul class="space-y-3">
              <li v-for="link in footerLinks.resources" :key="link.label">
                <a
                  :href="link.href"
                  class="text-sm text-ink-muted hover:text-ink transition-colors"
                >
                  {{ link.label }}
                </a>
              </li>
            </ul>
          </div>

          <!-- Company -->
          <div>
            <h3
              class="text-xs font-semibold text-heading uppercase tracking-widest mb-4"
            >
              Company
            </h3>
            <ul class="space-y-3">
              <li v-for="link in footerLinks.company" :key="link.label">
                <a
                  :href="link.href"
                  class="text-sm text-ink-muted hover:text-ink transition-colors"
                >
                  {{ link.label }}
                </a>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <!-- Watermark -->
    <div
      class="overflow-hidden select-none -pb-4 md:-pb-6 lg:-pb-8"
      aria-hidden="true"
    >
      <p
        class="text-watermark text-center font-black leading-none text-8xl md:text-9xl tracking-tighter whitespace-nowrap"
      >
        Store
      </p>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { Icon } from "@iconify/vue";
import { ref } from "vue";

const newsletterEmail = ref("");

const footerLinks = {
  categories: [
    { label: "Smartphones", href: "/products?category=smartphones" },
    { label: "Foldable Smartphones", href: "/products?category=foldable-smartphones" },
    { label: "Laptops & Ultrabooks", href: "/products?category=laptops-ultrabooks" },
    { label: "Gaming Laptops", href: "/products?category=gaming-laptops" },
    { label: "Tablets", href: "/products?category=tablets" },
    { label: "Chargers & Cables", href: "/products?category=chargers-cables" },
  ],
  customerService: [
    { label: "Help Center", href: "/help" },
    { label: "Track Order", href: "/track-order" },
    { label: "Returns & Exchanges", href: "/returns" },
    { label: "Shipping Info", href: "/shipping" },
    { label: "Contact Us", href: "/contact" },
    { label: "Size Guide", href: "/size-guide" },
    { label: "Gift Cards", href: "/gift-cards" },
  ],
  resources: [
    { label: "Blog", href: "/blog" },
    { label: "Buying Guide", href: "/guides" },
    { label: "Community", href: "/community" },
    { label: "Flash Deals", href: "/deals" },
    { label: "New Arrivals", href: "/new-arrivals" },
    { label: "Best Sellers", href: "/best-sellers" },
    { label: "Wishlist", href: "/wishlist" },
    { label: "Compare Products", href: "/compare" },
  ],
  company: [
    { label: "About Us", href: "/about" },
    { label: "Careers", href: "/careers" },
    { label: "Press", href: "/press" },
    { label: "Investors", href: "/investors" },
    { label: "Partnerships", href: "/partnerships" },
    { label: "Sustainability", href: "/sustainability" },
    { label: "Affiliates", href: "/affiliates" },
    { label: "See All", href: "/about" },
  ],
};

function subscribeNewsletter() {
  if (!newsletterEmail.value) return;
  console.log("Newsletter subscription:", newsletterEmail.value);
  newsletterEmail.value = "";
}
</script>
