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
        <nav class="flex flex-wrap items-center gap-2 text-xs text-ink-muted md:text-sm">
          <Link
            href="/dashboard/products"
            class="hover:text-ink transition-colors"
          >
            Products
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-ink-subtle" />
          <Link
            :href="`/dashboard/products/${product.slug}/variants`"
            class="hover:text-ink transition-colors truncate max-w-xs"
          >
            {{ product.name }}
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-ink-subtle" />
          <p class="text-ink-label font-medium">Create Variant</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
          >
            Create Variant
          </h1>
          <p class="text-xs text-ink-muted md:text-sm">
            Product: <span class="font-medium text-ink-label">{{ product.name }}</span>
          </p>
        </div>

        <!-- Form -->
        <form @submit.prevent="submitVariant('default')">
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
                    placeholder="Contoh: Midnight Black / 256GB"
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
                    placeholder="midnight-black-256gb"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.slug }"
                    @input="isSlugEdited = true"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.slug">
                  {{ form.errors.slug }}
                </p>
              </div>

              <!-- SKU -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> SKU </label>
                <div class="relative">
                  <input
                    name="sku"
                    v-model="form.sku"
                    type="text"
                    required
                    placeholder="SKU-PROD-001"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.sku }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.sku">
                  {{ form.errors.sku }}
                </p>
              </div>

              <!-- Price -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Price </label>
                <div class="relative">
                  <input
                    name="price"
                    v-model="form.price"
                    type="number"
                    min="0"
                    step="1"
                    required
                    placeholder="0"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.price }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.price">
                  {{ form.errors.price }}
                </p>
              </div>

              <!-- Stock -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Stock </label>
                <div class="relative">
                  <input
                    name="stock"
                    v-model="form.stock"
                    type="number"
                    min="0"
                    step="1"
                    required
                    placeholder="0"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.stock }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.stock">
                  {{ form.errors.stock }}
                </p>
              </div>

              <!-- Weight -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong">
                  Weight (gram)
                </label>
                <div class="relative">
                  <input
                    name="weight"
                    v-model="form.weight"
                    type="number"
                    min="1"
                    step="1"
                    required
                    placeholder="250"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.weight }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.weight">
                  {{ form.errors.weight }}
                </p>
              </div>

              <!-- Color -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong">
                  Color (Opsional)
                </label>
                <div class="relative">
                  <input
                    name="color"
                    v-model="form.color"
                    type="text"
                    placeholder="Contoh: Midnight Black"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.color }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.color">
                  {{ form.errors.color }}
                </p>
              </div>

              <!-- Size -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong">
                  Size (Opsional)
                </label>
                <div class="relative">
                  <input
                    name="size"
                    v-model="form.size"
                    type="text"
                    placeholder="Contoh: XL / 256GB"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.size }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.size">
                  {{ form.errors.size }}
                </p>
              </div>

              <!-- Status -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label class="text-sm font-medium text-ink-strong"> Status </label>
                <div
                  class="flex items-center gap-6 rounded-lg border border-input bg-input px-3.5 py-2"
                >
                  <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input
                      v-model="form.is_variant_active"
                      type="checkbox"
                      class="h-4 w-4 rounded border-input accent-primary focus:ring-0"
                    />
                    <span class="text-sm text-ink-label">Variant Active</span>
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
                    placeholder="Spesifikasi atau catatan tambahan variant..."
                    class="resize-none w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:outline-none focus:ring-2 focus:ring-focus focus:border-focus transition-all min-h-28"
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

              <!-- Images -->
              <div class="flex flex-col gap-2 md:col-span-2">
                <div class="flex items-center justify-between gap-2">
                  <label class="text-sm font-medium text-ink-strong">
                    Variant Images (Maks. 10 gambar)
                  </label>
                  <span class="text-xs text-ink-muted">
                    {{ newImageItems.length }} / 10 dipilih
                  </span>
                </div>

                <!-- File input -->
                <input
                  ref="fileInputRef"
                  name="images"
                  type="file"
                  accept="image/jpeg,image/png,image/webp"
                  multiple
                  class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  :class="{ 'border-danger': imageErrorMessages.length > 0 }"
                  @change="handleImagesChange"
                />

                <!-- Previews -->
                <div
                  v-if="newImageItems.length > 0"
                  class="grid grid-cols-2 gap-3 pt-2 md:grid-cols-4 lg:grid-cols-5"
                >
                  <div
                    v-for="(imageItem, imageIndex) in newImageItems"
                    :key="imageItem.previewUrl"
                    class="relative overflow-hidden rounded-lg border bg-elevated transition-all"
                    :class="
                      form.primary_image_index === imageIndex
                        ? 'border-primary ring-2 ring-primary'
                        : 'border-subtle'
                    "
                  >
                    <img
                      :src="imageItem.previewUrl"
                      alt="Variant preview"
                      class="aspect-square w-full object-cover"
                    />
                    <button
                      type="button"
                      class="absolute top-1.5 right-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-overlay text-overlay-ink hover:bg-danger-solid hover:text-danger-ink transition-colors cursor-pointer"
                      aria-label="Remove image"
                      @click="removeNewImage(imageIndex)"
                    >
                      <Icon icon="lucide:x" class="h-3.5 w-3.5" />
                    </button>
                    <button
                      type="button"
                      class="w-full px-3 py-2 text-sm font-medium transition-colors cursor-pointer"
                      :class="
                        form.primary_image_index === imageIndex
                          ? 'bg-primary text-primary-ink'
                          : 'bg-surface text-ink-label hover:bg-hover'
                      "
                      @click="form.primary_image_index = imageIndex"
                    >
                      {{
                        form.primary_image_index === imageIndex
                          ? "Primary Image"
                          : "Set Primary"
                      }}
                    </button>
                  </div>
                </div>

                <!-- Image errors -->
                <p
                  v-for="(errorText, errorIndex) in imageErrorMessages"
                  :key="errorIndex"
                  class="text-xs text-danger"
                >
                  {{ errorText }}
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
              :href="`/dashboard/products/${product.slug}/variants`"
              variant="third"
              size="md"
              :disabled="form.processing"
              class="w-auto"
            >
              Cancel
            </Button>

            <!-- Create -->
            <Button
              type="submit"
              variant="second"
              size="md"
              :loading="form.processing && submitMode === 'default'"
              :disabled="form.processing"
              class="w-auto"
            >
              Create
            </Button>

            <!-- Create & create another -->
            <Button
              type="button"
              variant="third"
              size="md"
              :loading="form.processing && submitMode === 'another'"
              :disabled="form.processing"
              class="w-auto"
              @click="submitVariant('another')"
            >
              Create & create another
            </Button>
          </div>
        </form>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup lang="ts">
import { ref, computed, watch, onUnmounted } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import DashboardLayout from "../../../Layouts/Dashboard/dashboard.vue";
import Button from "../../../Components/button.vue";

// Props
const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
});

// State
const isSlugEdited = ref(false);
const submitMode = ref("default");
const fileInputRef = ref<HTMLInputElement | null>(null);
const newImageItems = ref<Array<{ file: File; previewUrl: string }>>([]);

// Form
const form = useForm({
  name: "",
  slug: "",
  sku: "",
  price: 0,
  stock: 0,
  weight: 100,
  color: "",
  size: "",
  description: "",
  is_variant_active: true,
  images: [] as File[],
  primary_image_index: 0,
  create_another: false,
});

// Errors
const imageErrorMessages = computed(() => {
  const messages: string[] = [];
  for (const [errorKey, errorValue] of Object.entries(form.errors)) {
    if (errorKey === "images" || errorKey.startsWith("images.")) {
      messages.push(String(errorValue));
    }
  }
  return messages;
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

// Image handlers
function syncFormImages() {
  form.images = newImageItems.value.map((imageItem) => imageItem.file);
}

function handleImagesChange(changeEvent: Event) {
  const inputElement = changeEvent.target as HTMLInputElement;
  const selectedFiles = Array.from(inputElement.files ?? []);
  const remainingSlots = Math.max(0, 10 - newImageItems.value.length);

  for (const fileItem of selectedFiles.slice(0, remainingSlots)) {
    newImageItems.value.push({
      file: fileItem,
      previewUrl: URL.createObjectURL(fileItem),
    });
  }

  if (newImageItems.value.length > 0 && form.primary_image_index >= newImageItems.value.length) {
    form.primary_image_index = 0;
  }

  syncFormImages();
  if (fileInputRef.value) {
    fileInputRef.value.value = "";
  }
}

async function removeNewImage(targetIndex: number) {
  const result = await Swal.fire({
    icon: "warning",
    title: "Remove Image?",
    text: "Remove this image from the variant upload list?",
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

  const removedItem = newImageItems.value[targetIndex];
  if (removedItem) {
    URL.revokeObjectURL(removedItem.previewUrl);
  }
  newImageItems.value.splice(targetIndex, 1);

  if (newImageItems.value.length === 0) {
    form.primary_image_index = 0;
  } else if (form.primary_image_index === targetIndex) {
    form.primary_image_index = 0;
  } else if (form.primary_image_index > targetIndex) {
    form.primary_image_index -= 1;
  }

  syncFormImages();
}

function clearNewImages() {
  for (const imageItem of newImageItems.value) {
    URL.revokeObjectURL(imageItem.previewUrl);
  }
  newImageItems.value = [];
  form.images = [];
  form.primary_image_index = 0;
}

// Submit
function submitVariant(mode: "default" | "another") {
  submitMode.value = mode;
  form.create_another = mode === "another";
  syncFormImages();

  form.post(`/dashboard/products/${props.product.slug}/variants/store`, {
    forceFormData: true,
    onSuccess: () => {
      Swal.fire({
        toast: true,
        position: "top-end",
        icon: "success",
        title: "Berhasil!",
        text: "Variant berhasil ditambahkan.",
        timer: 2000,
        showConfirmButton: false,
      });

      if (mode === "another") {
        form.reset();
        form.is_variant_active = true;
        form.weight = 100;
        isSlugEdited.value = false;
        clearNewImages();
      }
    },
  });
}

onUnmounted(() => {
  for (const imageItem of newImageItems.value) {
    URL.revokeObjectURL(imageItem.previewUrl);
  }
});
</script>
