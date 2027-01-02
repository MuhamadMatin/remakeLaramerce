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
          <p class="text-ink-label font-medium">Edit Variant</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
          >
            Edit Variant
          </h1>
          <p class="text-xs text-ink-muted md:text-sm">
            Product: <span class="font-medium text-ink-label">{{ product.name }}</span>
          </p>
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

              <!-- SKU -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> SKU </label>
                <div class="relative">
                  <input
                    name="sku"
                    v-model="form.sku"
                    type="text"
                    required
                    :disabled="!canEditSku"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all disabled:bg-disabled disabled:text-ink-muted disabled:cursor-not-allowed"
                    :class="{ 'border-danger': form.errors.sku }"
                  />
                </div>
                <p v-if="!canEditSku" class="text-xs text-ink-muted">
                  SKU hanya dapat diubah oleh Admin atau Owner.
                </p>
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
                    Total: {{ totalImageCount }} / 10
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
                  v-if="totalImageCount > 0"
                  class="grid grid-cols-2 gap-3 pt-2 md:grid-cols-4 lg:grid-cols-5"
                >
                  <!-- Existing images -->
                  <div
                    v-for="existingItem in existingImages"
                    :key="existingItem.id_product_image"
                    class="relative overflow-hidden rounded-lg border bg-elevated transition-all"
                    :class="
                      form.primary_image_target ===
                      `existing:${existingItem.id_product_image}`
                        ? 'border-primary ring-2 ring-primary'
                        : 'border-subtle'
                    "
                  >
                    <img
                      :src="resolveImagePath(existingItem.image_path)"
                      alt="Variant image"
                      class="aspect-square w-full object-cover"
                    />
                    <button
                      type="button"
                      class="absolute top-1.5 right-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-overlay text-overlay-ink hover:bg-danger-solid hover:text-danger-ink transition-colors cursor-pointer"
                      aria-label="Remove existing image"
                      @click="removeExistingImage(existingItem.id_product_image)"
                    >
                      <Icon icon="lucide:x" class="h-3.5 w-3.5" />
                    </button>
                    <button
                      type="button"
                      class="w-full px-3 py-2 text-sm font-medium transition-colors cursor-pointer"
                      :class="
                        form.primary_image_target ===
                        `existing:${existingItem.id_product_image}`
                          ? 'bg-primary text-primary-ink'
                          : 'bg-surface text-ink-label hover:bg-hover'
                      "
                      @click="
                        form.primary_image_target = `existing:${existingItem.id_product_image}`
                      "
                    >
                      {{
                        form.primary_image_target ===
                        `existing:${existingItem.id_product_image}`
                          ? "Primary Image"
                          : "Set Primary"
                      }}
                    </button>
                  </div>

                  <!-- New images -->
                  <div
                    v-for="(newItem, newIndex) in newImageItems"
                    :key="newItem.previewUrl"
                    class="relative overflow-hidden rounded-lg border bg-elevated transition-all"
                    :class="
                      form.primary_image_target === `new:${newIndex}`
                        ? 'border-primary ring-2 ring-primary'
                        : 'border-subtle'
                    "
                  >
                    <img
                      :src="newItem.previewUrl"
                      alt="New variant image"
                      class="aspect-square w-full object-cover"
                    />
                    <span
                      class="absolute top-1.5 left-1.5 rounded bg-success-solid px-1.5 py-0.5 text-[10px] font-semibold text-success-ink"
                    >
                      New
                    </span>
                    <button
                      type="button"
                      class="absolute top-1.5 right-1.5 flex h-6 w-6 items-center justify-center rounded-full bg-overlay text-overlay-ink hover:bg-danger-solid hover:text-danger-ink transition-colors cursor-pointer"
                      aria-label="Remove new image"
                      @click="removeNewImage(newIndex)"
                    >
                      <Icon icon="lucide:x" class="h-3.5 w-3.5" />
                    </button>
                    <button
                      type="button"
                      class="w-full px-3 py-2 text-sm font-medium transition-colors cursor-pointer"
                      :class="
                        form.primary_image_target === `new:${newIndex}`
                          ? 'bg-primary text-primary-ink'
                          : 'bg-surface text-ink-label hover:bg-hover'
                      "
                      @click="form.primary_image_target = `new:${newIndex}`"
                    >
                      {{
                        form.primary_image_target === `new:${newIndex}`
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
import { ref, computed, onUnmounted } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import DashboardLayout from "../../../Layouts/Dashboard/dashboard.vue";
import Button from "../../../Components/button.vue";
import { usePermission } from "../../../../usePermission.js";

// Permissions
const { can } = usePermission();
const canEditSku = computed(() => can("product_variants.update"));

// Props
const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
  variant: {
    type: Object,
    required: true,
  },
});

// State
const fileInputRef = ref<HTMLInputElement | null>(null);
const existingImages = ref<Array<any>>([...(props.variant?.images ?? [])]);
const newImageItems = ref<Array<{ file: File; previewUrl: string }>>([]);

const initialPrimaryRecord =
  existingImages.value.find((imageItem) => Boolean(imageItem.is_primary)) ??
  existingImages.value[0] ??
  null;

// Form
const form = useForm({
  _method: "put",
  name: props.variant?.name ?? "",
  slug: props.variant?.slug ?? "",
  sku: props.variant?.sku ?? "",
  price: props.variant?.price ?? 0,
  stock: props.variant?.stock ?? 0,
  weight: props.variant?.weight ?? 100,
  color: props.variant?.color ?? "",
  size: props.variant?.size ?? "",
  description: props.variant?.description ?? "",
  is_variant_active: Boolean(props.variant?.is_variant_active ?? true),
  images: [] as File[],
  deleted_image_ids: [] as string[],
  primary_image_target: initialPrimaryRecord
    ? `existing:${initialPrimaryRecord.id_product_image}`
    : "",
});

const totalImageCount = computed(
  () => existingImages.value.length + newImageItems.value.length,
);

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

// Helpers
function resolveImagePath(imagePath?: string): string {
  if (!imagePath) return "";
  if (
    imagePath.startsWith("http://") ||
    imagePath.startsWith("https://") ||
    imagePath.startsWith("/")
  ) {
    return imagePath;
  }
  return `/storage/${imagePath}`;
}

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

function fallbackPrimaryTarget() {
  if (existingImages.value.length > 0) {
    form.primary_image_target = `existing:${existingImages.value[0].id_product_image}`;
  } else if (newImageItems.value.length > 0) {
    form.primary_image_target = "new:0";
  } else {
    form.primary_image_target = "";
  }
}

function syncFormImages() {
  form.images = newImageItems.value.map((imageItem) => imageItem.file);
}

// Image handlers
function handleImagesChange(changeEvent: Event) {
  const inputElement = changeEvent.target as HTMLInputElement;
  const selectedFiles = Array.from(inputElement.files ?? []);
  const remainingSlots = Math.max(0, 10 - totalImageCount.value);

  for (const fileItem of selectedFiles.slice(0, remainingSlots)) {
    newImageItems.value.push({
      file: fileItem,
      previewUrl: URL.createObjectURL(fileItem),
    });
  }

  if (!form.primary_image_target && newImageItems.value.length > 0) {
    form.primary_image_target = "new:0";
  }

  syncFormImages();
  if (fileInputRef.value) {
    fileInputRef.value.value = "";
  }
}

async function removeExistingImage(imageId: string) {
  const result = await Swal.fire({
    icon: "warning",
    title: "Delete Saved Image?",
    text: "Mark this variant image for deletion? It will be removed when you save.",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonText: "Yes, delete",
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

  existingImages.value = existingImages.value.filter(
    (imageItem) => imageItem.id_product_image !== imageId,
  );
  if (!form.deleted_image_ids.includes(imageId)) {
    form.deleted_image_ids.push(imageId);
  }
  if (form.primary_image_target === `existing:${imageId}`) {
    fallbackPrimaryTarget();
  }
}

async function removeNewImage(targetIndex: number) {
  const result = await Swal.fire({
    icon: "warning",
    title: "Remove Image?",
    text: "Remove this newly added image?",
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

  if (form.primary_image_target.startsWith("new:")) {
    const selectedIndex = Number(form.primary_image_target.slice(4));
    if (selectedIndex === targetIndex) {
      fallbackPrimaryTarget();
    } else if (selectedIndex > targetIndex) {
      form.primary_image_target = `new:${selectedIndex - 1}`;
    }
  }

  syncFormImages();
}

// Submit
function submitForm() {
  syncFormImages();

  form.post(
    `/dashboard/products/${props.product.slug}/variants/update/${props.variant.slug}`,
    {
      forceFormData: true,
      onSuccess: () => {
        Swal.fire({
          toast: true,
          position: "top-end",
          icon: "success",
          title: "Berhasil!",
          text: "Variant berhasil diperbarui.",
          timer: 2000,
          showConfirmButton: false,
        });
      },
    },
  );
}

onUnmounted(() => {
  for (const imageItem of newImageItems.value) {
    URL.revokeObjectURL(imageItem.previewUrl);
  }
});
</script>
