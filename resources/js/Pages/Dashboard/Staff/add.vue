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
            href="/dashboard/staff"
            class="hover:text-ink transition-colors"
          >
            Staff
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-ink-subtle" />
          <p class="text-ink-label font-medium">Create</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
          >
            Assign Staff
          </h1>
          <p class="text-xs text-ink-muted md:text-sm">
            Pilih user eksisting dan tentukan toko yang dikelolanya.
          </p>
        </div>

        <!-- Form -->
        <form @submit.prevent="submit(false)">
          <div
            class="bg-surface rounded-md border border-strong shadow-xs p-4 flex flex-col gap-6 md:p-6 lg:p-8"
          >
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
              <!-- User -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> User </label>
                <div class="relative">
                  <select
                    name="user_id"
                    v-model="form.user_id"
                    required
                    class="w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.user_id }"
                  >
                    <option value="">Pilih user</option>
                    <option
                      v-for="userItem in users"
                      :key="userItem.id_user"
                      :value="userItem.id_user"
                    >
                      {{ userItem.name }} ({{ userItem.username }} — {{ userItem.role?.slug || "user" }})
                    </option>
                  </select>
                  <Icon
                    icon="lucide:chevron-down"
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                  />
                </div>
                <p class="text-xs text-ink-muted">
                  User ber-role Customer akan otomatis diubah ke role Staff saat disimpan.
                </p>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.user_id">
                  {{ form.errors.user_id }}
                </p>
              </div>

              <!-- Store -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Store </label>
                <div class="relative">
                  <select
                    name="store_id"
                    v-model="form.store_id"
                    required
                    class="w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.store_id }"
                  >
                    <option value="">Pilih store</option>
                    <option
                      v-for="storeItem in stores"
                      :key="storeItem.id_store"
                      :value="storeItem.id_store"
                    >
                      {{ storeItem.name }}
                    </option>
                  </select>
                  <Icon
                    icon="lucide:chevron-down"
                    class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.store_id">
                  {{ form.errors.store_id }}
                </p>
              </div>

              <!-- Status -->
              <div class="flex flex-col gap-2 md:col-span-2">
                <label class="text-sm font-medium text-ink-strong"> Status </label>
                <label
                  class="inline-flex items-center gap-2.5 cursor-pointer select-none w-fit"
                >
                  <input
                    v-model="form.is_active"
                    type="checkbox"
                    class="h-4 w-4 rounded border-input bg-input text-primary accent-primary focus:ring-focus"
                  />
                  <span class="text-sm text-ink-label">
                    Active (dapat mengelola produk & varian toko ini)
                  </span>
                </label>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.is_active">
                  {{ form.errors.is_active }}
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
              href="/dashboard/staff"
              variant="third"
              size="md"
              class="w-auto"
            >
              Cancel
            </Button>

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
          </div>
        </form>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup lang="ts">
import { Link, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";

// Props
const props = defineProps({
  users: {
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
const defaultStoreId =
  props.stores.length === 1
    ? (props.stores[0] as Record<string, string>).id_store
    : "";

const form = useForm({
  user_id: "",
  store_id: defaultStoreId,
  is_active: true,
  create_another: false,
});

// Submit
function submit(createAnother: boolean) {
  form.create_another = createAnother;
  form.post("/dashboard/staff/store");
}
</script>
