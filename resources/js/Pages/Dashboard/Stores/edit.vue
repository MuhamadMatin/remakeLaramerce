<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-slate-50 text-gray-900 flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 flex flex-col gap-6 md:p-6 lg:p-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-gray-500 md:text-sm">
          <Link
            href="/dashboard/stores"
            class="hover:text-gray-900 transition-colors"
          >
            Stores
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <p class="text-gray-700 font-medium">Edit</p>
        </nav>

        <!-- Header -->
        <div
          class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between"
        >
          <div class="flex flex-col gap-1">
            <h1
              class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl"
            >
              Edit Store
            </h1>
            <p class="text-xs text-gray-500 md:text-sm">
              Perbarui informasi toko, logo, dan pemilik.
            </p>
          </div>
          <Badge
            :label="`${Number(store.staffs_count ?? 0)} staff terdaftar`"
            :variant="Number(store.staffs_count ?? 0) > 0 ? 'emerald' : 'default'"
            class="w-fit"
          />
        </div>

        <!-- Form -->
        <form @submit.prevent="submit">
          <div
            class="bg-white rounded-md border border-gray-200 shadow-xs p-4 flex flex-col gap-6 md:p-6 lg:p-8"
          >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
              <!-- Name -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800">
                  Store Name
                </label>
                <input
                  name="name"
                  v-model="form.name"
                  type="text"
                  required
                  class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                  :class="{ 'border-red-500': form.errors.name }"
                />
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.name">
                  {{ form.errors.name }}
                </p>
              </div>

              <!-- Email -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800"> Email </label>
                <input
                  name="email"
                  v-model="form.email"
                  type="email"
                  required
                  class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                  :class="{ 'border-red-500': form.errors.email }"
                />
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.email">
                  {{ form.errors.email }}
                </p>
              </div>

              <!-- Phone -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800">
                  Phone Number
                </label>
                <input
                  name="phone_number"
                  v-model="form.phone_number"
                  type="text"
                  required
                  class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                  :class="{ 'border-red-500': form.errors.phone_number }"
                />
                <p
                  class="mt-1 text-xs text-red-500"
                  v-if="form.errors.phone_number"
                >
                  {{ form.errors.phone_number }}
                </p>
              </div>

              <!-- Owner -->
              <div v-if="is_admin" class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800"> Owner </label>
                <input
                  v-model="ownerSearch"
                  type="text"
                  placeholder="Cari nama, username, atau email owner..."
                  class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                  @input="handleOwnerSearch"
                />
                <div class="relative">
                  <select
                    name="owner_id"
                    v-model="form.owner_id"
                    required
                    class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.owner_id }"
                  >
                    <option value="">Pilih owner</option>
                    <option
                      v-for="ownerItem in ownerOptions"
                      :key="ownerItem.id_owner"
                      :value="ownerItem.id_owner"
                    >
                      {{ formatOwnerLabel(ownerItem) }}
                    </option>
                  </select>
                  <Icon
                    icon="lucide:chevron-down"
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                  />
                </div>
                <p v-if="isSearchingOwners" class="text-xs text-gray-400">
                  Mencari owner...
                </p>
                <p
                  class="mt-1 text-xs text-red-500"
                  v-if="form.errors.owner_id"
                >
                  {{ form.errors.owner_id }}
                </p>
              </div>

              <div v-else class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800"> Owner </label>
                <div
                  class="rounded-lg border border-gray-200 bg-gray-50 px-3.5 py-2 text-sm text-gray-700"
                >
                  <p class="font-medium text-gray-900">
                    {{ store.owner?.user?.name || "-" }}
                  </p>
                  <p class="text-xs text-gray-500">
                    {{ store.owner?.user?.email || "-" }}
                  </p>
                </div>
              </div>

              <!-- Logo -->
              <div class="flex flex-col gap-2 md:col-span-2">
                <label class="text-sm font-medium text-gray-800">
                  Logo (Opsional)
                </label>

                <div
                  v-if="previewUrl"
                  class="flex items-center gap-4 rounded-lg border border-gray-200 bg-gray-50 p-3 w-fit"
                >
                  <img
                    :src="previewUrl"
                    alt="Logo Preview"
                    class="h-20 w-20 rounded-md border border-gray-200 bg-white object-cover"
                  />
                  <button
                    type="button"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors cursor-pointer"
                    @click="removeLogo"
                  >
                    Hapus logo
                  </button>
                </div>

                <input
                  ref="logoInputRef"
                  name="logo"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                  :class="{ 'border-red-500': form.errors.logo }"
                  @change="handleLogoChange"
                />
                <p class="text-xs text-gray-500">
                  Biarkan kosong jika tidak ingin mengganti logo saat ini.
                </p>
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.logo">
                  {{ form.errors.logo }}
                </p>
              </div>

              <!-- Description -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label class="text-sm font-medium text-gray-800">
                  Description
                </label>
                <textarea
                  name="description"
                  v-model="form.description"
                  required
                  class="resize-none w-full min-h-36 rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                  :class="{ 'border-red-500': form.errors.description }"
                />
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
            class="flex flex-wrap items-center justify-end gap-2 mt-4"
          >
            <Button
              href="/dashboard/stores"
              variant="third"
              size="md"
              :disabled="form.processing"
              class="w-auto"
            >
              Cancel
            </Button>

            <Button
              type="submit"
              variant="second"
              size="md"
              :loading="form.processing"
              class="w-auto"
            >
              Save Changes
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
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";
import Badge from "../../Components/badge.vue";

// Props
const props = defineProps({
  store: {
    type: Object,
    required: true,
  },
  owners: {
    type: Array,
    default: () => [],
  },
  is_admin: {
    type: Boolean,
    default: false,
  },
});

// Path helper
function resolveLogoPath(path?: string): string | null {
  if (!path) return null;
  if (
    path.startsWith("http://") ||
    path.startsWith("https://") ||
    path.startsWith("/") ||
    path.startsWith("data:")
  ) {
    return path;
  }
  return `/storage/${path}`;
}

// State
const ownerSearch = ref("");
const ownerOptions = ref<any[]>([...(props.owners as any[])]);
const isSearchingOwners = ref(false);
const previewUrl = ref<string | null>(resolveLogoPath(props.store?.logo_path));
const isObjectPreview = ref(false);
const logoInputRef = ref<HTMLInputElement | null>(null);
let ownerSearchTimer: ReturnType<typeof setTimeout> | null = null;

watch(
  () => props.owners,
  (nextOwners) => {
    ownerOptions.value = [...(nextOwners as any[])];
  },
);

// Form
const form = useForm({
  _method: "put",
  name: props.store?.name ?? "",
  email: props.store?.email ?? "",
  phone_number: props.store?.phone_number ?? "",
  description: props.store?.description ?? "",
  owner_id: props.store?.owner_id ?? "",
  logo: null as File | null,
  remove_logo: false,
});

// Format helper
function formatOwnerLabel(ownerItem: any): string {
  const userName = ownerItem?.user?.name || "Owner";
  const userEmail = ownerItem?.user?.email || "";
  const storeSuffix = ownerItem?.store?.name
    ? ` — ${ownerItem.store.name}`
    : " — Belum punya store";

  return userEmail
    ? `${userName} (${userEmail})${storeSuffix}`
    : `${userName}${storeSuffix}`;
}

// Owner search
function handleOwnerSearch() {
  if (ownerSearchTimer) {
    clearTimeout(ownerSearchTimer);
  }

  ownerSearchTimer = setTimeout(async () => {
    const keyword = ownerSearch.value.trim();
    if (!keyword) {
      ownerOptions.value = [...(props.owners as any[])];
      return;
    }

    isSearchingOwners.value = true;
    try {
      const response = await fetch(
        `/dashboard/stores/search-owners?q=${encodeURIComponent(keyword)}`,
        { headers: { Accept: "application/json" } },
      );
      if (!response.ok) {
        return;
      }

      const data = await response.json();
      const fetchedOwners = Array.isArray(data.owners) ? data.owners : [];
      const currentSelected = ownerOptions.value.find(
        (item) => item.id_owner === form.owner_id,
      );

      if (
        currentSelected &&
        !fetchedOwners.some((item: any) => item.id_owner === form.owner_id)
      ) {
        ownerOptions.value = [currentSelected, ...fetchedOwners];
      } else {
        ownerOptions.value = fetchedOwners;
      }
    } finally {
      isSearchingOwners.value = false;
    }
  }, 300);
}

// Logo handlers
function handleLogoChange(event: Event) {
  const target = event.target as HTMLInputElement;
  const file = target.files?.[0];
  if (file) {
    if (isObjectPreview.value && previewUrl.value) {
      URL.revokeObjectURL(previewUrl.value);
    }
    form.logo = file;
    form.remove_logo = false;
    previewUrl.value = URL.createObjectURL(file);
    isObjectPreview.value = true;
  }
}

function removeLogo() {
  if (isObjectPreview.value && previewUrl.value) {
    URL.revokeObjectURL(previewUrl.value);
  }
  previewUrl.value = null;
  isObjectPreview.value = false;
  form.logo = null;
  form.remove_logo = true;
  if (logoInputRef.value) {
    logoInputRef.value.value = "";
  }
}

// Submit
function submit() {
  form.post(`/dashboard/stores/update/${props.store?.id_store}`, {
    forceFormData: true,
  });
}
</script>
