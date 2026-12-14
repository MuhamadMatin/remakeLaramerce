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
            href="/dashboard/roles"
            class="hover:text-gray-900 transition-colors"
          >
            Roles
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <p class="text-gray-700 font-medium">Create</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl"
          >
            Create Role
          </h1>
        </div>

        <!-- Form -->
        <form @submit.prevent="submit(false)" class="flex flex-col gap-6">
          <!-- Metadata -->
          <div
            class="bg-white rounded-md border border-gray-200 shadow-xs p-4 flex flex-col gap-6 md:p-6 lg:p-8"
          >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
              <!-- Name -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800"> Name </label>
                <input
                  name="name"
                  v-model="form.name"
                  type="text"
                  required
                  placeholder="Contoh: Warehouse Operator"
                  class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                  :class="{ 'border-red-500': form.errors.name }"
                  @input="syncSlugFromName"
                />
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.name">
                  {{ form.errors.name }}
                </p>
              </div>

              <!-- Slug -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-gray-800"> Slug </label>
                <input
                  name="slug"
                  v-model="form.slug"
                  type="text"
                  required
                  placeholder="warehouse_operator"
                  class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                  :class="{ 'border-red-500': form.errors.slug }"
                  @input="isSlugEdited = true"
                />
                <p class="mt-1 text-xs text-red-500" v-if="form.errors.slug">
                  {{ form.errors.slug }}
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
                  rows="3"
                  placeholder="Deskripsi singkat tanggung jawab role..."
                  class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
                ></textarea>
              </div>
            </div>
          </div>

          <!-- Permission Matrix -->
          <div
            class="bg-white rounded-md border border-gray-200 shadow-xs p-4 flex flex-col gap-6 md:p-6 lg:p-8"
          >
            <div
              class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between"
            >
              <div>
                <h2 class="text-base font-bold text-gray-900 md:text-lg">
                  Permissions Matrix
                </h2>
                <p class="text-xs text-gray-500">
                  Pilih izin akses fitur yang diberikan untuk role ini.
                </p>
              </div>
              <p class="text-xs font-semibold text-gray-700">
                Terpilih: {{ form.permissions.length }} permission
              </p>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
              <div
                v-for="(moduleItems, moduleName) in groupedPermissions"
                :key="moduleName"
                class="rounded-lg border border-gray-200 p-4 flex flex-col gap-3"
              >
                <div
                  class="flex items-center justify-between border-b border-gray-100 pb-2"
                >
                  <span
                    class="text-xs font-semibold uppercase tracking-wider text-gray-700"
                  >
                    {{ moduleName }}
                  </span>
                  <div class="flex items-center gap-2 text-xs">
                    <button
                      type="button"
                      class="font-medium text-gray-600 hover:text-gray-900 cursor-pointer"
                      @click="selectModule(moduleItems)"
                    >
                      Select all
                    </button>
                    <span class="text-gray-300">|</span>
                    <button
                      type="button"
                      class="font-medium text-red-500 hover:text-red-700 cursor-pointer"
                      @click="clearModule(moduleItems)"
                    >
                      Clear
                    </button>
                  </div>
                </div>

                <div class="flex flex-col gap-2">
                  <label
                    v-for="perm in moduleItems"
                    :key="perm.id_permission"
                    class="flex items-start gap-2.5 rounded-lg border border-gray-100 bg-gray-50 p-2.5 cursor-pointer select-none"
                  >
                    <input
                      type="checkbox"
                      :value="perm.id_permission"
                      v-model="form.permissions"
                      class="mt-0.5 h-4 w-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900"
                    />
                    <div class="flex-1 min-w-0">
                      <p class="text-xs font-semibold text-gray-900 md:text-sm">
                        {{ perm.name }}
                      </p>
                      <p class="font-mono text-xs text-gray-500 truncate">
                        {{ perm.slug }}
                      </p>
                    </div>
                  </label>
                </div>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div
            class="flex flex-col gap-3 md:flex-row md:justify-end md:items-center"
          >
            <Button
              type="submit"
              variant="second"
              size="md"
              :loading="form.processing"
              class="w-full md:w-auto"
            >
              Create
            </Button>
            <Button
              type="button"
              variant="third"
              size="md"
              :disabled="form.processing"
              class="w-full md:w-auto"
              @click="submit(true)"
            >
              Create & create another
            </Button>
            <Button
              href="/dashboard/roles"
              variant="third"
              size="md"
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
import { ref, computed } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";

// Props
const props = defineProps({
  grouped_permissions: {
    type: Object,
    default: () => ({}),
  },
});

// State
const isSlugEdited = ref(false);
const groupedPermissions = computed(() => props.grouped_permissions ?? {});

const form = useForm({
  name: "",
  slug: "",
  description: "",
  permissions: [] as string[],
  create_another: false,
});

// Slug helper
function syncSlugFromName() {
  if (isSlugEdited.value) return;
  form.slug = form.name
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9\s_]/g, "")
    .replace(/\s+/g, "_");
}

// Module helpers
function selectModule(moduleItems: Array<{ id_permission: string }>) {
  const existing = new Set(form.permissions);
  for (const item of moduleItems) {
    existing.add(item.id_permission);
  }
  form.permissions = Array.from(existing);
}

function clearModule(moduleItems: Array<{ id_permission: string }>) {
  const removeSet = new Set(moduleItems.map((item) => item.id_permission));
  form.permissions = form.permissions.filter((item) => !removeSet.has(item));
}

// Submit
function submit(createAnother: boolean) {
  form.create_another = createAnother;
  form.post("/dashboard/roles/store");
}
</script>
