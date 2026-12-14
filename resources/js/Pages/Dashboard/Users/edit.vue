<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-[#f8fafc] text-gray-900 flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 md:p-6 lg:p-8 flex flex-col gap-6">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs md:text-sm text-gray-500">
          <Link
            href="/dashboard/users"
            class="hover:text-gray-900 transition-colors"
          >
            Users
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <p class="text-gray-700 font-medium">Edit</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl"
          >
            Edit User
          </h1>
        </div>

        <!-- Form -->
        <form @submit.prevent="submit">
          <div
            class="bg-white rounded-md border border-gray-200 shadow-xs p-4 md:p-6 lg:p-8 flex flex-col gap-6"
          >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
              <!-- Name -->
              <div class="flex flex-col gap-1.5">
                <label for="name" class="text-sm font-medium text-gray-800">
                  Name
                </label>
                <div class="relative">
                  <input
                    name="name"
                    v-model="form.name"
                    type="text"
                    required
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.name }"
                  />
                </div>
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.name">
                  {{ form.errors.name }}
                </p>
              </div>

              <!-- Username -->
              <div class="flex flex-col gap-1.5">
                <label for="username" class="text-sm font-medium text-gray-800">
                  Username
                </label>
                <div class="relative">
                  <input
                    name="username"
                    v-model="form.username"
                    type="text"
                    required
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.username }"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-red-500"
                  v-if="form.errors.username"
                >
                  {{ form.errors.username }}
                </p>
              </div>

              <!-- Email -->
              <div class="flex flex-col gap-1.5">
                <label for="email" class="text-sm font-medium text-gray-800">
                  Email
                </label>
                <div class="relative">
                  <input
                    name="email"
                    v-model="form.email"
                    type="text"
                    required
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.email }"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-red-500"
                  v-if="form.errors.email"
                >
                  {{ form.errors.email }}
                </p>
              </div>

              <!-- Phone -->
              <div class="flex flex-col gap-1.5">
                <label for="telp" class="text-sm font-medium text-gray-800">
                  Phone number
                </label>
                <div class="relative">
                  <input
                    name="telp"
                    v-model="form.number_phone"
                    type="text"
                    required
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.number_phone }"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-red-500"
                  v-if="form.errors.number_phone"
                >
                  {{ form.errors.number_phone }}
                </p>
              </div>

              <!-- Image -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label for="image" class="text-sm font-medium text-gray-800">
                  Photo user
                </label>

                <!-- Show Preview -->
                <div v-if="previewUrl" class="mb-2">
                  <img
                    :src="previewUrl"
                    alt="Image Preview"
                    width="150"
                    class="rounded-lg border border-gray-200 object-cover shadow-xs"
                  />
                </div>

                <div class="relative">
                  <input
                    name="image"
                    type="file"
                    accept="image/*"
                    @change="handleImageChange"
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.photo }"
                  />
                </div>
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.photo">
                  {{ form.errors.photo }}
                </p>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div
            class="flex flex-col gap-3 mt-4 md:flex-row md:justify-end md:items-center"
          >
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

            <!-- Cancel -->
            <Button
              href="/dashboard/users"
              variant="third"
              size="md"
              class="w-auto"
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
import { ref } from "vue";
import { Link, useForm, router } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";
import Swal from "sweetalert2";

// Props
const props = defineProps({
  user: {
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

const previewUrl = ref(resolveImagePath(props.user?.photo));

const form = useForm({
  _method: "put",
  name: props.user?.name ?? null,
  username: props.user?.username ?? null,
  email: props.user?.email ?? null,
  number_phone: props.user?.number_phone ?? null,
  photo: null,
});

const handleImageChange = (e: Event) => {
  const target = e.target as HTMLInputElement;
  const file = target.files?.[0];
  if (file) {
    form.photo = file;
    previewUrl.value = URL.createObjectURL(file); // Local preview
  }
};

function submit() {
  form.post(`/dashboard/users/update/${props.user?.username}`, {
    forceFormData: true,
  });
}
</script>
