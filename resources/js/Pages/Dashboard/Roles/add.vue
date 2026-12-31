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
            href="/dashboard/roles"
            class="hover:text-ink transition-colors"
          >
            Roles
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-ink-subtle" />
          <p class="text-ink-label font-medium">Create</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
          >
            Create Role
          </h1>
        </div>

        <!-- Form -->
        <form @submit.prevent="submit(false)" class="flex flex-col gap-6">
          <!-- Metadata -->
          <div
            class="bg-surface rounded-md border border-strong shadow-xs p-4 flex flex-col gap-6 md:p-6 lg:p-8"
          >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
              <!-- Name -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Name </label>
                <input
                  name="name"
                  v-model="form.name"
                  type="text"
                  required
                  placeholder="Contoh: Warehouse Operator"
                  class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  :class="{ 'border-danger': form.errors.name }"
                  @input="syncSlugFromName"
                />
                <p class="mt-1 text-xs text-danger" v-if="form.errors.name">
                  {{ form.errors.name }}
                </p>
              </div>

              <!-- Slug -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Slug </label>
                <input
                  name="slug"
                  v-model="form.slug"
                  type="text"
                  required
                  placeholder="warehouse_operator"
                  class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                  :class="{ 'border-danger': form.errors.slug }"
                  @input="isSlugEdited = true"
                />
                <p class="mt-1 text-xs text-danger" v-if="form.errors.slug">
                  {{ form.errors.slug }}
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
                  rows="3"
                  placeholder="Deskripsi singkat tanggung jawab role..."
                  class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                ></textarea>
              </div>
            </div>
          </div>

          <!-- Permission Matrix -->
          <div
            class="bg-surface rounded-md border border-strong shadow-xs p-4 flex flex-col gap-6 md:p-6 lg:p-8"
          >
            <div
              class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between"
            >
              <div>
                <h2 class="text-base font-bold text-heading md:text-lg">
                  Permissions Matrix
                </h2>
                <p class="text-xs text-ink-muted">
                  Pilih izin akses fitur yang diberikan untuk role ini.
                </p>
              </div>
              <p class="text-xs font-semibold text-ink-label">
                Terpilih: {{ form.permissions.length }} permission
              </p>
            </div>

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
              <div
                v-for="(moduleItems, moduleName) in groupedPermissions"
                :key="moduleName"
                class="rounded-lg border border-strong p-4 flex flex-col gap-3"
              >
                <div
                  class="flex items-center justify-between border-b border-subtle pb-2"
                >
                  <span
                    class="text-xs font-semibold uppercase tracking-wider text-ink-label"
                  >
                    {{ moduleName }}
                  </span>
                  <div class="flex items-center gap-2 text-xs">
                    <button
                      type="button"
                      class="font-medium text-ink-secondary hover:text-ink cursor-pointer"
                      @click="selectModule(moduleItems)"
                    >
                      Select all
                    </button>
                    <span class="text-ink-subtle">|</span>
                    <button
                      type="button"
                      class="font-medium text-danger hover:text-hard-danger cursor-pointer"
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
                    class="flex items-start gap-2.5 rounded-lg border border-subtle bg-elevated p-2.5 cursor-pointer select-none"
                  >
                    <input
                      type="checkbox"
                      :value="perm.id_permission"
                      v-model="form.permissions"
                      class="mt-0.5 h-4 w-4 rounded border-input bg-input text-primary accent-primary focus:ring-focus"
                    />
                    <div class="flex-1 min-w-0">
                      <p class="text-xs font-semibold text-ink md:text-sm">
                        {{ perm.name }}
                      </p>
                      <p class="font-mono text-xs text-ink-muted truncate">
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
            class="flex flex-wrap items-center justify-end gap-2"
          >
            <Button
              href="/dashboard/roles"
              variant="third"
              size="md"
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
              Create
            </Button>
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
import Swal from "sweetalert2";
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

async function clearModule(moduleItems: Array<{ id_permission: string }>) {
  const removeSet = new Set(moduleItems.map((item) => item.id_permission));
  const hasSelected = form.permissions.some((item) => removeSet.has(item));
  if (!hasSelected) return;

  const result = await Swal.fire({
    icon: "warning",
    title: "Clear Module Permissions?",
    text: "Clear all selected permissions in this module?",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonText: "Yes, clear",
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

  form.permissions = form.permissions.filter((item) => !removeSet.has(item));
}

// Submit
function submit(createAnother: boolean) {
  form.create_another = createAnother;
  form.post("/dashboard/roles/store");
}
</script>
