<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-dashboard text-ink flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 flex flex-col gap-6 md:p-6 lg:p-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-ink-muted md:text-sm">
          <Link
            href="/dashboard/stores"
            class="hover:text-ink transition-colors"
          >
            Stores
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-ink-subtle" />
          <p class="text-ink-label font-medium">Edit</p>
        </nav>

        <!-- Header -->
        <div
          class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between"
        >
          <div class="flex flex-col gap-1">
            <h1
              class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
            >
              Edit Store
            </h1>
            <p class="text-xs text-ink-muted md:text-sm">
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
            class="bg-surface rounded-md border border-strong shadow-xs p-4 flex flex-col gap-6 md:p-6 lg:p-8"
          >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
              <!-- Name -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong">
                  Store Name
                </label>
                <input
                  name="name"
                  v-model="form.name"
                  type="text"
                  required
                  class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  :class="{ 'border-danger': form.errors.name }"
                />
                <p class="mt-1 text-xs text-danger" v-if="form.errors.name">
                  {{ form.errors.name }}
                </p>
              </div>

              <!-- Email -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Email </label>
                <input
                  name="email"
                  v-model="form.email"
                  type="email"
                  required
                  class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  :class="{ 'border-danger': form.errors.email }"
                />
                <p class="mt-1 text-xs text-danger" v-if="form.errors.email">
                  {{ form.errors.email }}
                </p>
              </div>

              <!-- Phone -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong">
                  Phone Number
                </label>
                <input
                  name="phone_number"
                  v-model="form.phone_number"
                  type="text"
                  required
                  class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  :class="{ 'border-danger': form.errors.phone_number }"
                />
                <p
                  class="mt-1 text-xs text-danger"
                  v-if="form.errors.phone_number"
                >
                  {{ form.errors.phone_number }}
                </p>
              </div>

              <!-- Owner -->
              <div v-if="is_admin" class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Owner </label>
                <input
                  v-model="ownerSearch"
                  type="text"
                  placeholder="Cari nama, username, atau email owner..."
                  class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  @input="handleOwnerSearch"
                />
                <div class="relative">
                  <select
                    name="owner_id"
                    v-model="form.owner_id"
                    required
                    class="w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.owner_id }"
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
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                  />
                </div>
                <p v-if="isSearchingOwners" class="text-xs text-ink-subtle">
                  Mencari owner...
                </p>
                <p
                  class="mt-1 text-xs text-danger"
                  v-if="form.errors.owner_id"
                >
                  {{ form.errors.owner_id }}
                </p>
              </div>

              <div v-else class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Owner </label>
                <div
                  class="rounded-lg border border-strong bg-elevated px-3.5 py-2 text-sm text-ink-label"
                >
                  <p class="font-medium text-ink">
                    {{ store.owner?.user?.name || "-" }}
                  </p>
                  <p class="text-xs text-ink-muted">
                    {{ store.owner?.user?.email || "-" }}
                  </p>
                </div>
              </div>

              <!-- Logo -->
              <div class="flex flex-col gap-2 md:col-span-2">
                <label class="text-sm font-medium text-ink-strong">
                  Logo (Opsional)
                </label>

                <div
                  v-if="previewUrl"
                  class="flex items-center gap-4 rounded-lg border border-subtle bg-elevated p-3 w-fit"
                >
                  <img
                    :src="previewUrl"
                    alt="Logo Preview"
                    class="h-20 w-20 rounded-md border border-subtle bg-elevated object-cover"
                  />
                  <button
                    type="button"
                    class="rounded-lg border border-input bg-surface px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors cursor-pointer"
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
                  class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  :class="{ 'border-danger': form.errors.logo }"
                  @change="handleLogoChange"
                />
                <p class="text-xs text-ink-muted">
                  Biarkan kosong jika tidak ingin mengganti logo saat ini.
                </p>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.logo">
                  {{ form.errors.logo }}
                </p>
              </div>

              <!-- Description -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label class="text-sm font-medium text-ink-strong">
                  Description
                </label>
                <textarea
                  name="description"
                  v-model="form.description"
                  required
                  class="resize-none w-full min-h-36 rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  :class="{ 'border-danger': form.errors.description }"
                />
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
import Swal from "sweetalert2";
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

async function removeLogo() {
  const result = await Swal.fire({
    icon: "warning",
    title: "Remove Store Logo?",
    text: "Remove the current store logo? This change will be applied when you save.",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonText: "Yes, remove",
    cancelButtonText: "Cancel",
    buttonsStyling: false,
    customClass: {
      confirmButton:
        "rounded-lg bg-danger-solid px-4 py-2 text-sm font-medium text-danger-ink hover:bg-danger-solid-hover transition-colors cursor-pointer",
      cancelButton:
        "rounded-lg border border-strong bg-elevated px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors cursor-pointer",
    },
  });
  if (!result.isConfirmed) return;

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
