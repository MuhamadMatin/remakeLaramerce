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
        <nav class="flex items-center gap-2 text-xs text-gray-500 md:text-sm">
          <Link
            href="/dashboard/products"
            class="hover:text-gray-900 transition-colors"
          >
            Products
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <p class="text-gray-700 font-medium">Create</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl"
          >
            Create Product
          </h1>
        </div>

        <!-- No store notice -->
        <div
          v-if="!hasAvailableStores"
          class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"
        >
          <Icon icon="lucide:alert-triangle" class="h-5 w-5 shrink-0 mt-0.5" />
          <p>
            Akun Anda belum terhubung dengan store mana pun. Hubungi admin atau
            buat store terlebih dahulu sebelum menambahkan produk.
          </p>
        </div>

        <!-- Form -->
        <form @submit.prevent="submitProduct('default')">
          <div
            class="bg-white rounded-md border border-gray-200 shadow-xs p-4 flex flex-col gap-6 md:p-6 lg:p-8"
          >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
              <!-- Name -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800"> Name </label>
                <div class="relative">
                  <input
                    name="name"
                    v-model="form.name"
                    type="text"
                    required
                    placeholder="Contoh: Wireless Mechanical Keyboard"
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.name }"
                  />
                </div>
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.name">
                  {{ form.errors.name }}
                </p>
              </div>

              <!-- Slug -->
              <div class="flex flex-col gap-1.5">
                <div class="flex items-center justify-between gap-2">
                  <label class="text-sm font-medium text-gray-800">
                    Slug
                  </label>
                  <button
                    type="button"
                    class="text-xs font-medium text-gray-500 hover:text-gray-900 transition-colors cursor-pointer"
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
                    placeholder="wireless-mechanical-keyboard"
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.slug }"
                    @input="isSlugEdited = true"
                  />
                </div>
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.slug">
                  {{ form.errors.slug }}
                </p>
              </div>

              <!-- Category -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800">
                  Category
                </label>
                <div class="relative">
                  <select
                    name="category_id"
                    v-model="form.category_id"
                    required
                    class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.category_id }"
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
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-red-500"
                  v-if="form.errors.category_id"
                >
                  {{ form.errors.category_id }}
                </p>
              </div>

              <!-- Brand -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800">
                  Brand (Opsional)
                </label>
                <div class="relative">
                  <select
                    name="brand_id"
                    v-model="form.brand_id"
                    class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.brand_id }"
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
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-red-500"
                  v-if="form.errors.brand_id"
                >
                  {{ form.errors.brand_id }}
                </p>
              </div>

              <!-- Store -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800"> Store </label>
                <input
                  v-if="is_admin"
                  v-model="storeSearch"
                  type="text"
                  placeholder="Cari nama store..."
                  class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                  @input="handleStoreSearch"
                />
                <div class="relative">
                  <select
                    name="store_id"
                    v-model="form.store_id"
                    required
                    :disabled="!hasAvailableStores"
                    class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all disabled:bg-gray-100 disabled:text-gray-400"
                    :class="{ 'border-red-500': form.errors.store_id }"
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
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                  />
                </div>
                <p v-if="isSearchingStores" class="text-xs text-gray-400">
                  Mencari store...
                </p>
                <p
                  class="mt-1 text-xs text-red-500"
                  v-if="form.errors.store_id"
                >
                  {{ form.errors.store_id }}
                </p>
              </div>

              <!-- Visibility -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800">
                  Status & Visibility
                </label>
                <div
                  class="flex flex-wrap items-center gap-6 rounded-lg border border-gray-300 bg-white px-3.5 py-2.5"
                >
                  <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input
                      v-model="form.is_active"
                      type="checkbox"
                      class="h-4 w-4 rounded border-gray-300 text-gray-900 focus:ring-0"
                    />
                    <span class="text-sm text-gray-700">Active</span>
                  </label>

                  <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input
                      v-model="form.is_featured"
                      type="checkbox"
                      class="h-4 w-4 rounded border-gray-300 text-gray-900 focus:ring-0"
                    />
                    <span class="text-sm text-gray-700">Featured</span>
                  </label>
                </div>
              </div>

              <!-- Description -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label class="text-sm font-medium text-gray-800">
                  Description
                </label>
                <div class="relative">
                  <textarea
                    name="description"
                    v-model="form.description"
                    placeholder="Tulis deskripsi produk..."
                    class="resize-none w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:border-gray-900 transition-all min-h-36"
                    :class="{ 'border-red-500': form.errors.description }"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-red-500"
                  v-if="form.errors.description"
                >
                  {{ form.errors.description }}
                </p>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div
            class="flex flex-col gap-3 mt-4 md:flex-row md:justify-end md:items-center"
          >
            <!-- Create -->
            <Button
              type="submit"
              variant="second"
              size="md"
              :loading="form.processing && submitMode === 'default'"
              :disabled="form.processing || !hasAvailableStores"
              class="w-full md:w-auto"
            >
              Create
            </Button>

            <!-- Create & manage variants -->
            <Button
              type="button"
              variant="third"
              size="md"
              icon="lucide:layers"
              :loading="form.processing && submitMode === 'variants'"
              :disabled="form.processing || !hasAvailableStores"
              class="w-full md:w-auto"
              @click="submitProduct('variants')"
            >
              Create & manage variants
            </Button>

            <!-- Create & create another -->
            <Button
              type="button"
              variant="third"
              size="md"
              :loading="form.processing && submitMode === 'another'"
              :disabled="form.processing || !hasAvailableStores"
              class="w-full md:w-auto"
              @click="submitProduct('another')"
            >
              Create & create another
            </Button>

            <!-- Cancel -->
            <Button
              href="/dashboard/products"
              variant="third"
              size="md"
              :disabled="form.processing"
              class="w-full md:w-auto"
            >
              Cancel
            </Button>
          </div>
        </form>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup lang="ts">
import { ref, computed, watch } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";

// Props
const props = defineProps({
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

// State
const isSlugEdited = ref(false);
const submitMode = ref("default");
const storeSearch = ref("");
const storeOptions = ref<any[]>([...(props.stores as any[])]);
const isSearchingStores = ref(false);
let storeSearchTimer: ReturnType<typeof setTimeout> | null = null;

const defaultStoreId = computed(() =>
  props.stores.length === 1 ? (props.stores[0] as any).id_store : "",
);
const hasAvailableStores = computed(
  () => props.stores.length > 0 || storeOptions.value.length > 0,
);

watch(
  () => props.stores,
  (nextStores) => {
    storeOptions.value = [...(nextStores as any[])];
  },
);

// Store search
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

// Form
const form = useForm({
  name: "",
  slug: "",
  category_id: "",
  brand_id: "",
  store_id: defaultStoreId.value,
  is_active: true,
  is_featured: false,
  description: "",
  create_another: false,
  manage_variants: false,
});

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
  isSlugEdited.value = false;
}

watch(
  () => form.name,
  (nextName) => {
    if (!isSlugEdited.value) {
      form.slug = buildSlug(nextName || "");
    }
  },
);

// Toast
function showSuccessToast(message: string) {
  Swal.fire({
    toast: true,
    position: "top-end",
    icon: "success",
    title: "Berhasil!",
    text: message,
    timer: 2000,
    showConfirmButton: false,
  });
}

// Submit
function submitProduct(mode: "default" | "another" | "variants") {
  submitMode.value = mode;
  form.create_another = mode === "another";
  form.manage_variants = mode === "variants";

  form.post("/dashboard/products/store", {
    onSuccess: () => {
      if (mode === "another") {
        form.reset();
        form.store_id = defaultStoreId.value;
        form.is_active = true;
        form.is_featured = false;
        isSlugEdited.value = false;
        showSuccessToast("Product berhasil ditambahkan.");
      } else if (mode === "variants") {
        showSuccessToast("Product ditambahkan. Silakan kelola variant.");
      } else {
        showSuccessToast("Product berhasil ditambahkan.");
      }
    },
  });
}
</script>
