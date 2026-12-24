<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-dashboard text-ink flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 md:p-6 lg:p-8 flex flex-col gap-6">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-ink-muted md:text-sm">
          <Link
            href="/dashboard/products"
            class="hover:text-ink transition-colors"
          >
            Products
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-ink-subtle" />
          <p class="text-ink-label font-medium">Edit</p>
        </nav>

        <!-- Header -->
        <div
          class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
        >
          <h1
            class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
          >
            Edit Product
          </h1>
          <Button
            :href="`/dashboard/products/${product?.slug}/variants`"
            variant="third"
            size="md"
            icon="lucide:layers"
            class="self-end md:self-auto"
          >
            Manage Variants ({{ product?.variants_count ?? 0 }})
          </Button>
        </div>

        <!-- Form -->
        <form @submit.prevent="submitForm">
          <div
            class="bg-surface rounded-md border border-strong shadow-xs p-4 flex flex-col gap-6 md:p-6 lg:p-8"
          >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
              <!-- Name -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Name </label>
                <div class="relative">
                  <input
                    name="name"
                    v-model="form.name"
                    type="text"
                    required
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.name }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.name">
                  {{ form.errors.name }}
                </p>
              </div>

              <!-- Slug -->
              <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between gap-2">
                  <label class="text-sm font-medium text-ink-strong">
                    Slug
                  </label>
                  <button
                    type="button"
                    class="text-xs font-medium text-ink-muted hover:text-ink transition-colors cursor-pointer"
                    @click="syncSlugFromName"
                  >
                    Generate from name
                  </button>
                </div>
                <div class="relative">
                  <input
                    name="slug"
                    v-model="form.slug"
                    type="text"
                    required
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.slug }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.slug">
                  {{ form.errors.slug }}
                </p>
              </div>

              <!-- Category -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong">
                  Category
                </label>
                <div class="relative">
                  <select
                    name="category_id"
                    v-model="form.category_id"
                    required
                    class="w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.category_id }"
                  >
                    <option value="">Pilih category</option>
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
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-danger"
                  v-if="form.errors.category_id"
                >
                  {{ form.errors.category_id }}
                </p>
              </div>

              <!-- Brand -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong">
                  Brand (Opsional)
                </label>
                <div class="relative">
                  <select
                    name="brand_id"
                    v-model="form.brand_id"
                    class="w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.brand_id }"
                  >
                    <option value="">Tanpa brand</option>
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
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-danger"
                  v-if="form.errors.brand_id"
                >
                  {{ form.errors.brand_id }}
                </p>
              </div>

              <!-- Store -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Store </label>
                <input
                  v-if="is_admin"
                  v-model="storeSearch"
                  type="text"
                  placeholder="Cari nama store..."
                  class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  @input="handleStoreSearch"
                />
                <div class="relative">
                  <select
                    name="store_id"
                    v-model="form.store_id"
                    required
                    class="w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.store_id }"
                  >
                    <option value="">Pilih store</option>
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
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                  />
                </div>
                <p v-if="isSearchingStores" class="text-xs text-ink-subtle">
                  Mencari store...
                </p>
                <p
                  class="mt-1 text-xs text-danger"
                  v-if="form.errors.store_id"
                >
                  {{ form.errors.store_id }}
                </p>
              </div>

              <!-- Visibility -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong">
                  Status & Visibility
                </label>
                <div
                  class="flex flex-wrap items-center gap-6 rounded-lg border border-input bg-input px-3.5 py-2"
                >
                  <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input
                      v-model="form.is_active"
                      type="checkbox"
                      class="h-4 w-4 rounded border-input accent-primary focus:ring-0"
                    />
                    <span class="text-sm text-ink-label">Active</span>
                  </label>

                  <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input
                      v-model="form.is_featured"
                      type="checkbox"
                      class="h-4 w-4 rounded border-input accent-primary focus:ring-0"
                    />
                    <span class="text-sm text-ink-label">Featured</span>
                  </label>
                </div>
              </div>

              <!-- Description -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label class="text-sm font-medium text-ink-strong">
                  Description
                </label>
                <div class="relative">
                  <textarea
                    name="description"
                    v-model="form.description"
                    class="resize-none w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:outline-none focus:ring-2 focus:ring-focus focus:border-focus transition-all min-h-36"
                    :class="{ 'border-danger': form.errors.description }"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-danger"
                  v-if="form.errors.description"
                >
                  {{ form.errors.description }}
                </p>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div
            class="flex flex-wrap items-center justify-end gap-2 mt-4"
          >
            <!-- Cancel -->
            <Button
              href="/dashboard/products"
              variant="third"
              size="md"
              :disabled="form.processing"
              class="w-auto"
            >
              Cancel
            </Button>

            <!-- Edit -->
            <Button
              type="submit"
              variant="second"
              size="md"
              :loading="form.processing"
              class="w-auto"
            >
              Edit
            </Button>
          </div>
        </form>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup lang="ts">
import { ref, watch } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";

// Props
const props = defineProps({
  product: {
    type: Object,
    required: true,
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
});

// Form
const form = useForm({
  name: props.product?.name ?? "",
  slug: props.product?.slug ?? "",
  category_id: props.product?.category_id ?? "",
  brand_id: props.product?.brand_id ?? "",
  store_id: props.product?.store_id ?? "",
  is_active: Boolean(props.product?.is_active ?? true),
  is_featured: Boolean(props.product?.is_featured ?? false),
  description: props.product?.description ?? "",
});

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

function handleStoreSearch() {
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
        (item) => item.id_store === form.store_id,
      );

      if (
        currentSelected &&
        !fetchedStores.some((item: any) => item.id_store === form.store_id)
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

// Slug helper
function buildSlug(rawText: string): string {
  return rawText
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9\s-]/g, "")
    .replace(/\s+/g, "-")
    .replace(/-+/g, "-");
}

function syncSlugFromName() {
  form.slug = buildSlug(form.name || "");
}

// Submit
function submitForm() {
  form.put(`/dashboard/products/update/${props.product?.slug}`, {
    onSuccess: () => {
      Swal.fire({
        toast: true,
        position: "top-end",
        icon: "success",
        title: "Berhasil!",
        text: "Product berhasil diperbarui.",
        timer: 2000,
        showConfirmButton: false,
      });
    },
  });
}
</script>
