<template>
  <nav id="breadcrumb" class="mb-4 sm:mb-6" aria-label="Breadcrumb">
    <ol
      class="flex flex-wrap items-center gap-1.5 text-xs sm:text-sm text-ink-muted"
    >
      <li
        v-for="(item, index) in items"
        :key="index"
        class="flex items-center gap-1.5"
      >
        <!-- Link -->
        <Link
          v-if="item.href && index < items.length - 1"
          :href="item.href"
          class="text-ink-muted hover:text-ink transition-colors"
        >
          {{ item.label }}
        </Link>

        <!-- Current -->
        <p
          v-else
          class="font-semibold text-ink truncate max-w-xs sm:max-w-md"
        >
          {{ item.label }}
        </p>

        <!-- Separator -->
        <p
          v-if="index < items.length - 1"
          class="text-ink-subtle select-none"
          aria-hidden="true"
        >
          /
        </p>
      </li>
    </ol>
  </nav>
</template>

<script setup lang="ts">
import { Link } from "@inertiajs/vue3";

defineProps({
  items: {
    type: Object,
    required: true,
    label: {
      type: String,
      required: true,
    },
    href: {
      type: String,
      required: false,
    },
  },
});
</script>
