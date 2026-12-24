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
        <nav class="flex items-center gap-2 text-xs md:text-sm text-ink-muted">
          <Link
            href="/dashboard/brands"
            class="hover:text-ink transition-colors"
          >
            Brands
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-ink-subtle" />
          <p class="text-ink-label font-medium">Edit</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
          >
            Edit Brand
          </h1>
        </div>

        <!-- Form -->
        <form @submit.prevent="submit">
          <div
            class="bg-surface rounded-md border border-strong shadow-xs p-4 md:p-6 lg:p-8 flex flex-col gap-6"
          >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
              <!-- Name -->
              <div class="flex flex-col gap-1.5">
                <label for="name" class="text-sm font-medium text-ink-strong">
                  Name
                </label>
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
                <label for="slug" class="text-sm font-medium text-ink-strong">
                  Slug
                </label>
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

              <!-- Description -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label
                  for="description"
                  class="text-sm font-medium text-ink-strong"
                >
                  Description
                </label>
                <div class="relative">
                  <textarea
                    name="description"
                    v-model="form.description"
                    type="text"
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

              <!-- Image -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label for="image" class="text-sm font-medium text-ink-strong">
                  Image Brand
                </label>

                <!-- Show Preview -->
                <div v-if="previewUrl" class="mb-2 w-fit overflow-hidden rounded-lg border border-subtle bg-elevated shadow-xs">
                  <img
                    :src="previewUrl"
                    alt="Image Preview"
                    width="150"
                    class="object-cover"
                  />
                </div>

                <div class="relative">
                  <input
                    name="image"
                    type="file"
                    accept="image/*"
                    @change="handleImageChange"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.image }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.image">
                  {{ form.errors.image }}
                </p>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div
            class="flex flex-wrap items-center justify-end gap-2 mt-4"
          >
            <Button
              href="/dashboard/brands"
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
              Edit
            </Button>
          </div>
        </form>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup lang="ts">
import { ref } from "vue";
import { Link, useForm, router } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";
import Swal from "sweetalert2";

// Props
const props = defineProps({
  brand: {
    type: Object,
  },
});

function resolveImagePath(path?: string) {
  if (!path) return null;
  if (
    path.startsWith("http://") ||
    path.startsWith("https://") ||
    path.startsWith("/")
  ) {
    return path;
  }
  return `/storage/${path}`;
}

const previewUrl = ref(resolveImagePath(props.brand?.image_path));

const form = useForm({
  _method: "put",
  name: props.brand?.name ?? null,
  slug: props.brand?.slug ?? null,
  description: props.brand?.description ?? null,
  image: null,
});

const handleImageChange = (e: Event) => {
  const target = e.target as HTMLInputElement;
  const file = target.files?.[0];
  if (file) {
    form.image = file;
    previewUrl.value = URL.createObjectURL(file); // Local preview
  }
};

function submit() {
  form.post(`/dashboard/brands/update/${props.brand?.slug}`, {
    forceFormData: true,
  });
}
</script>
