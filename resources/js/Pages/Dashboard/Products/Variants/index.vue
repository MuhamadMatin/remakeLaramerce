<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-slate-50 text-gray-900 flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 md:p-6 lg:p-8 flex flex-col gap-6">
        <!-- Breadcrumb -->
        <nav class="flex flex-wrap items-center gap-2 text-xs text-gray-500 md:text-sm">
          <Link
            href="/dashboard/products"
            class="hover:text-gray-900 transition-colors"
          >
            Products
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <Link
            :href="`/dashboard/products/edit/${product.slug}`"
            class="hover:text-gray-900 transition-colors truncate max-w-xs"
          >
            {{ product.name }}
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <p class="text-gray-700 font-medium">Variants</p>
        </nav>

        <!-- Header -->
        <div
          class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
          <div class="flex flex-col gap-1">
            <h1
              class="text-2xl font-bold text-gray-950 tracking-tight md:text-3xl"
            >
              Variants — {{ product.name }}
            </h1>
            <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 md:text-sm">
              <span v-if="product.category?.name">
                Category: <strong class="text-gray-700">{{ product.category.name }}</strong>
              </span>
              <span v-if="product.brand?.name">
                • Brand: <strong class="text-gray-700">{{ product.brand.name }}</strong>
              </span>
              <span v-if="product.store?.name">
                • Store: <strong class="text-gray-700">{{ product.store.name }}</strong>
              </span>
            </div>
          </div>

          <div class="flex flex-col gap-2 md:flex-row md:items-center">
            <Button
              href="/dashboard/products"
              variant="third"
              size="md"
              icon="lucide:arrow-left"
              class="w-full md:w-auto"
            >
              Back to Products
            </Button>
            <Button
              v-if="can('product_variants.create')"
              :href="`/dashboard/products/${product.slug}/variants/add`"
              variant="second"
              size="md"
              icon="lucide:plus"
              class="w-full md:w-auto"
            >
              New Variant
            </Button>
          </div>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="variants.data"
          :meta="variants"
          :filters="filters"
          row-key="id_product_variant"
          image-base-url="/storage"
          :route-name="`/dashboard/products/${product.slug}/variants`"
          :edit-route="canEditVariant ? `/dashboard/products/${product.slug}/variants/edit/:slug` : null"
          :delete-route="can('product_variants.delete') ? `/dashboard/products/${product.slug}/variants/delete/:slug` : null"
          :bulk-delete-route="can('product_variants.delete') ? `/dashboard/products/${product.slug}/variants/bulk-destroy` : ''"
          :deletable="can('product_variants.delete')"
          :hard-deletable="can('product_variants.hard_delete')"
          :hard-delete-route="can('product_variants.hard_delete') ? `/dashboard/products/${product.slug}/variants/hard-delete/:slug` : null"
          :bulk-hard-delete-route="can('product_variants.hard_delete') ? `/dashboard/products/${product.slug}/variants/bulk-hard-delete` : ''"
          :show-deleted-filter="can('records.view_deleted')"
          :show-group-by="false"
          date-filter-label="Created at"
        >
          <!-- Filters -->
          <template #filters="{ form }">
            <div class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
              >
                Status
              </label>
              <div class="relative">
                <select
                  v-model="form.is_variant_active"
                  class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-2.5 py-1.5 pr-8 text-xs text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 md:text-sm"
                >
                  <option value="">All</option>
                  <option value="1">Active</option>
                  <option value="0">Inactive</option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-gray-400"
                />
              </div>
            </div>
          </template>

          <!-- Price cell -->
          <template #cell-price="{ value }">
            <span class="font-medium text-gray-900">
              {{ formatCurrency(value) }}
            </span>
          </template>

          <!-- Stock cell -->
          <template #cell-stock="{ value }">
            <span
              class="font-medium"
              :class="Number(value) <= 0 ? 'text-rose-600' : 'text-gray-700'"
            >
              {{ value ?? 0 }}
            </span>
          </template>

          <!-- Weight cell -->
          <template #cell-weight="{ value }">
            <span>{{ value ?? 0 }} g</span>
          </template>

          <!-- Color cell -->
          <template #cell-color="{ value }">
            <span>{{ value || "-" }}</span>
          </template>

          <!-- Size cell -->
          <template #cell-size="{ value }">
            <span>{{ value || "-" }}</span>
          </template>

          <!-- Status cell -->
          <template #cell-is_variant_active="{ value }">
            <Badge
              :label="value ? 'Active' : 'Inactive'"
              :variant="value ? 'emerald' : 'rose'"
            />
          </template>
        </DataTable>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup lang="ts">
import { computed } from "vue";
import { Link } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../../../Layouts/Dashboard/dashboard.vue";
import DataTable from "../../../Components/datatables.vue";
import Button from "../../../Components/button.vue";
import Badge from "../../../Components/badge.vue";
import { formatCurrency } from "../../../../formatCurrency.js";
import { usePermission } from "../../../../usePermission.js";

// Permissions
const { can, canAny } = usePermission();
const canEditVariant = computed(() =>
  canAny(["product_variants.update", "product_variants.update_operational"]),
);

// Props
const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
  variants: {
    type: Object,
    required: true,
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
});

// Columns
const columns = computed(() => {
  const baseColumns = [
    {
      key: "image",
      label: "Image",
      data: "primary_image.image_path",
      type: "image",
    },
    { key: "name", label: "Nama", data: "name" },
    { key: "sku", label: "SKU", data: "sku" },
    { key: "price", label: "Price", data: "price" },
    { key: "stock", label: "Stock", data: "stock" },
    { key: "weight", label: "Weight", data: "weight" },
    { key: "color", label: "Color", data: "color" },
    { key: "size", label: "Size", data: "size" },
    { key: "is_variant_active", label: "Status", data: "is_variant_active" },
  ];

  if (
    props.filters?.deleted_records === "with" ||
    props.filters?.deleted_records === "only"
  ) {
    baseColumns.push(
      {
        key: "deleted_at",
        label: "Deleted At",
        data: "deleted_at",
        type: "datetime",
      },
      {
        key: "deleted_by",
        label: "Deleted By",
        data: "deleted_by",
      },
    );
  }

  return baseColumns;
});
</script>
