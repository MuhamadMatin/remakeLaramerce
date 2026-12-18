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
            href="/dashboard/users"
            class="hover:text-gray-900 transition-colors"
          >
            {{ isStaffMode ? "Staff" : "Users" }}
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <p class="text-gray-700 font-medium">Create</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl"
          >
            {{ isStaffMode ? "Create Staff" : "Create User" }}
          </h1>
        </div>

        <!-- Form -->
        <form @submit.prevent="submit(false)">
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
                <label class="text-sm font-medium text-gray-800">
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
                <label class="text-sm font-medium text-gray-800"> Email </label>
                <div class="relative">
                  <input
                    name="email"
                    v-model="form.email"
                    type="email"
                    required
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                    :class="{ 'border-red-500': form.errors.email }"
                  />
                </div>
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.email">
                  {{ form.errors.email }}
                </p>
              </div>

              <!-- Phone -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800">
                  Phone number
                </label>
                <div class="relative">
                  <input
                    name="number_phone"
                    v-model="form.number_phone"
                    type="text"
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

              <!-- Role -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label class="text-sm font-medium text-gray-800"> Role </label>
                <div class="relative">
                  <select
                    name="role_id"
                    v-model="form.role_id"
                    :disabled="isStaffMode"
                    required
                    class="w-full appearance-none rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 pr-9 text-sm text-gray-900 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all disabled:bg-gray-100 disabled:text-gray-500 disabled:cursor-not-allowed"
                    :class="{ 'border-red-500': form.errors.role_id }"
                  >
                    <option value="">Pilih role</option>
                    <option
                      v-for="roleItem in roles"
                      :key="roleItem.id_role"
                      :value="roleItem.id_role"
                    >
                      {{ roleItem.name }} ({{ roleItem.slug }})
                    </option>
                  </select>
                  <Icon
                    icon="lucide:chevron-down"
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                  />
                </div>
                <p v-if="isStaffMode" class="text-xs text-gray-500">
                  Owner hanya dapat menambahkan akun dengan role Staff.
                </p>
                <p v-else class="text-xs text-gray-500">
                  Memilih role Store Owner (owner) otomatis menyiapkan data owner agar user dapat ditetapkan sebagai pemilik toko di menu Store.
                </p>
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.role_id">
                  {{ form.errors.role_id }}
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
              :loading="form.processing"
              class="w-auto"
            >
              Create
            </Button>

            <!-- Create another -->
            <Button
              type="button"
              variant="third"
              size="md"
              :disabled="form.processing"
              class="w-auto"
              @click="submit(true)"
            >
              Create & create another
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
import { computed } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";

// Props
const props = defineProps({
  roles: {
    type: Array,
    default: () => [],
  },
  is_staff_mode: {
    type: Boolean,
    default: false,
  },
});

// State
const isStaffMode = computed(() => Boolean(props.is_staff_mode));
const defaultRoleId = computed(() => {
  if (isStaffMode.value && props.roles.length > 0) {
    return props.roles[0].id_role;
  }
  const customerRole = props.roles.find(
    (item: Record<string, string>) => item.slug === "customer",
  );
  return customerRole?.id_role ?? "";
});

const form = useForm({
  name: "",
  username: "",
  email: "",
  number_phone: "",
  role_id: defaultRoleId.value,
  create_another: false,
});

// Submit
function submit(createAnother: boolean) {
  form.create_another = createAnother;
  form.post("/dashboard/users/store");
}
</script>
