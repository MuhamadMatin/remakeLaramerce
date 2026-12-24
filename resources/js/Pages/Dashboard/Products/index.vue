<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-slate-50 text-gray-900 flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 md:p-6 lg:p-8 flex flex-col gap-6">
        <!-- Header -->
        <div
          class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
          <h1
            class="text-2xl font-bold text-gray-950 tracking-tight md:text-3xl"
          >
            Products
          </h1>
          <Button
            v-if="can('products.create')"
            href="/dashboard/products/add"
            variant="second"
            size="md"
            icon="lucide:plus"
            class="self-end md:self-auto"
          >
            New Product
          </Button>
        </div>

        <!-- Table -->
        <DataTable
          :columns="columns"
          :rows="products.data"
          :meta="products"
          :filters="filters"
          row-key="id_product"
          image-base-url="/storage"
          route-name="/dashboard/products"
          :edit-route="can('products.update') ? '/dashboard/products/edit/:slug' : null"
          :delete-route="can('products.delete') ? '/dashboard/products/delete/:slug' : null"
          :bulk-delete-route="can('products.delete') ? '/dashboard/products/bulk-destroy' : ''"
          :deletable="can('products.delete')"
          :hard-deletable="can('products.hard_delete')"
          :hard-delete-route="can('products.hard_delete') ? '/dashboard/products/hard-delete/:slug' : null"
          :bulk-hard-delete-route="can('products.hard_delete') ? '/dashboard/products/bulk-hard-delete' : ''"
          :show-deleted-filter="can('records.view_deleted')"
          :show-group-by="false"
          date-filter-label="Created at"
        >
          <!-- Filters -->
          <template #filters="{ form }">
            <!-- Category -->
            <div class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
              >
                Category
              </label>
              <div class="relative">
                <select
                  v-model="form.category_id"
                  class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                >
                  <option value="">All categories</option>
                  <option
                    v-for="categoryItem in categories"
                    :key="categoryItem.id_category"
                    :value="categoryItem.id_category"
                  >
                    {{ categoryItem.name }}
                  </option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                />
              </div>
            </div>

            <!-- Brand -->
            <div class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
              >
                Brand
              </label>
              <div class="relative">
                <select
                  v-model="form.brand_id"
                  class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                >
                  <option value="">All brands</option>
                  <option
                    v-for="brandItem in brands"
                    :key="brandItem.id_brand"
                    :value="brandItem.id_brand"
                  >
                    {{ brandItem.name }}
                  </option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                />
              </div>
            </div>

            <!-- Store -->
            <div v-if="canFilterStore" class="space-y-1.5">
              <label
                class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
              >
                Store
              </label>
              <input
                v-model="storeSearch"
                type="text"
                placeholder="Cari nama store..."
                class="block w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-700 placeholder-gray-400 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                @input="handleStoreSearch(form.store_id)"
              />
              <div class="relative">
                <select
                  v-model="form.store_id"
                  class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                >
                  <option value="">All stores</option>
                  <option
                    v-for="storeItem in storeOptions"
                    :key="storeItem.id_store"
                    :value="storeItem.id_store"
                  >
                    {{ storeItem.name }}
                  </option>
                </select>
                <Icon
                  icon="lucide:chevron-down"
                  class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                />
              </div>
              <p v-if="isSearchingStores" class="text-xs text-gray-400">
                Mencari store...
              </p>
            </div>

            <!-- Status & Featured -->
            <div class="grid grid-cols-2 gap-2">
              <div class="space-y-1.5">
                <label
                  class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
                >
                  Status
                </label>
                <div class="relative">
                  <select
                    v-model="form.is_active"
                    class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                  >
                    <option value="">All</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                  </select>
                  <Icon
                    icon="lucide:chevron-down"
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                  />
                </div>
              </div>

              <div class="space-y-1.5">
                <label
                  class="block text-xs font-semibold uppercase tracking-wide text-gray-500"
                >
                  Featured
                </label>
                <div class="relative">
                  <select
                    v-model="form.is_featured"
                    class="block w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-700 shadow-xs focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                  >
                    <option value="">All</option>
                    <option value="1">Featured</option>
                    <option value="0">Regular</option>
                  </select>
                  <Icon
                    icon="lucide:chevron-down"
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                  />
                </div>
              </div>
            </div>
          </template>

          <!-- Brand cell -->
          <template #cell-brand="{ value }">
            <span>{{ value || "-" }}</span>
          </template>

          <!-- Variants count cell -->
          <template #cell-variants_count="{ row }">
            <Link
              v-if="!row.deleted_at"
              :href="`/dashboard/products/${row.slug}/variants`"
              class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-medium transition-colors"
              :class="
                Number(row.variants_count) > 0
                  ? 'border-gray-200 bg-gray-100 text-gray-900 hover:bg-gray-900 hover:text-white'
                  : 'border-amber-200 bg-amber-50 text-amber-700 hover:bg-amber-100'
              "
            >
              <Icon icon="lucide:layers" class="h-3.5 w-3.5" />
              <span>{{ row.variants_count ?? 0 }} Variants</span>
            </Link>
            <span
              v-else
              class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-gray-50 px-2.5 py-1 text-xs font-medium text-gray-400"
            >
              <Icon icon="lucide:layers" class="h-3.5 w-3.5" />
              <span>{{ row.variants_count ?? 0 }} Variants</span>
            </span>
          </template>

          <!-- Discount cell -->
          <template #cell-discount="{ row }">
            <span
              v-if="row.active_discount_summary"
              class="inline-flex items-center rounded bg-red-500 px-2 py-0.5 text-xs font-semibold text-white"
            >
              {{
                formatDiscountBadge(
                  row.active_discount_summary,
                  row.active_discount_summary.discount_amount,
                )
              }}
            </span>
            <Badge v-else label="None" variant="default" />
          </template>

          <!-- Status cell -->
          <template #cell-is_active="{ value }">
            <Badge
              :label="value ? 'Active' : 'Inactive'"
              :variant="value ? 'emerald' : 'rose'"
            />
          </template>

          <!-- Featured cell -->
          <template #cell-is_featured="{ value }">
            <Badge
              :label="value ? 'Featured' : 'Regular'"
              :variant="value ? 'amber' : 'default'"
            />
          </template>
        </DataTable>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup lang="ts">
import { computed, ref, watch } from "vue";
import { Link } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import DataTable from "../../Components/datatables.vue";
import Button from "../../Components/button.vue";
import Badge from "../../Components/badge.vue";
import { formatDiscountBadge } from "../../../formatCurrency.js";
import { usePermission } from "../../../usePermission.js";

// Props
const props = defineProps({
  products: {
    type: Object,
    required: true,
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
  categories: {
    type: Array,
    default: () => [],
  },
  brands: {
    type: Array,
    default: () => [],
  },
  stores: {
    type: Array,
    default: () => [],
  },
  is_admin: {
    type: Boolean,
    default: false,
  },
  can_filter_store: {
    type: Boolean,
    default: null,
  },
});

// Permissions
const { can, hasRole } = usePermission();

// Store filter visibility
const canFilterStore = computed(() =>
  typeof props.can_filter_store === "boolean"
    ? props.can_filter_store
    : hasRole("admin"),
);

// Store search
const storeSearch = ref("");
const storeOptions = ref<any[]>([...(props.stores as any[])]);
const isSearchingStores = ref(false);
let storeSearchTimer: ReturnType<typeof setTimeout> | null = null;

watch(
  () => props.stores,
  (nextStores) => {
    storeOptions.value = [...(nextStores as any[])];
  },
);

function handleStoreSearch(selectedStoreId: string) {
  if (storeSearchTimer) {
    clearTimeout(storeSearchTimer);
  }

  storeSearchTimer = setTimeout(async () => {
    const keyword = storeSearch.value.trim();
    if (!keyword) {
      storeOptions.value = [...(props.stores as any[])];
      return;
    }

    isSearchingStores.value = true;
    try {
      const response = await fetch(
        `/dashboard/stores/search?q=${encodeURIComponent(keyword)}`,
        { headers: { Accept: "application/json" } },
      );
      if (!response.ok) {
        return;
      }

      const data = await response.json();
      const fetchedStores = Array.isArray(data.stores) ? data.stores : [];
      const currentSelected = storeOptions.value.find(
        (item) => item.id_store === selectedStoreId,
      );

      if (
        currentSelected &&
        !fetchedStores.some((item: any) => item.id_store === selectedStoreId)
      ) {
        storeOptions.value = [currentSelected, ...fetchedStores];
      } else {
        storeOptions.value = fetchedStores;
      }
    } finally {
      isSearchingStores.value = false;
    }
  }, 300);
}

// Columns
const columns = computed(() => {
  const baseColumns = [
    {
      key: "image",
      label: "Image",
      data: "variants.0.images.0.image_path",
      type: "image",
    },
    { key: "name", label: "Nama", data: "name" },
    { key: "category", label: "Category", data: "category.name" },
    { key: "brand", label: "Brand", data: "brand.name" },
    { key: "store", label: "Store", data: "store.name" },
    { key: "variants_count", label: "Variants", data: "variants_count" },
    {
      key: "discount",
      label: "Discount",
      data: "active_discount_summary",
      sortable: false,
    },
    { key: "is_active", label: "Status", data: "is_active" },
    { key: "is_featured", label: "Featured", data: "is_featured" },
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
