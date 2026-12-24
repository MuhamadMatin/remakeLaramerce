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
            href="/dashboard/customers"
            class="hover:text-ink transition-colors"
          >
            Customers
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-ink-subtle" />
          <p class="text-ink-label font-medium">Create</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
          >
            Create Customer
          </h1>
          <p class="text-xs text-ink-muted md:text-sm">
            Tambahkan akun pelanggan baru. Setelah dibuat, data akun bersifat read-only pada halaman Customer dan alamat dapat dikelola di halaman Detail.
          </p>
        </div>

        <!-- Form -->
        <form @submit.prevent="submit(false)">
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
                    placeholder="Nama lengkap customer"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.name }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.name">
                  {{ form.errors.name }}
                </p>
              </div>

              <!-- Username -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong">
                  Username
                </label>
                <div class="relative">
                  <input
                    name="username"
                    v-model="form.username"
                    type="text"
                    required
                    placeholder="username_customer"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.username }"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-danger"
                  v-if="form.errors.username"
                >
                  {{ form.errors.username }}
                </p>
              </div>

              <!-- Email -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong"> Email </label>
                <div class="relative">
                  <input
                    name="email"
                    v-model="form.email"
                    type="email"
                    required
                    placeholder="customer@example.com"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.email }"
                  />
                </div>
                <p class="mt-1 text-xs text-danger" v-if="form.errors.email">
                  {{ form.errors.email }}
                </p>
              </div>

              <!-- Phone -->
              <div class="flex flex-col gap-1.5">
                <label class="text-sm font-medium text-ink-strong">
                  Phone number
                </label>
                <div class="relative">
                  <input
                    name="number_phone"
                    v-model="form.number_phone"
                    type="text"
                    placeholder="08xxxxxxxxxx"
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-2 focus:ring-focus transition-all"
                    :class="{ 'border-danger': form.errors.number_phone }"
                  />
                </div>
                <p
                  class="mt-1 text-xs text-danger"
                  v-if="form.errors.number_phone"
                >
                  {{ form.errors.number_phone }}
                </p>
              </div>

              <!-- Role info -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label class="text-sm font-medium text-ink-strong"> Role </label>
                <div
                  class="rounded-lg border border-strong bg-elevated px-3.5 py-2 text-sm text-ink-secondary"
                >
                  Customer (otomatis ditetapkan &amp; memakai password default sistem)
                </div>
              </div>
            </div>
          </div>

          <!-- Actions -->
          <div
            class="flex flex-wrap items-center justify-end gap-2 mt-4"
          >
            <!-- Cancel -->
            <Button
              href="/dashboard/customers"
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

// Form state
const form = useForm({
  name: "",
  username: "",
  email: "",
  number_phone: "",
  create_another: false,
});

// Submit
function submit(createAnother: boolean) {
  form.create_another = createAnother;
  form.post("/dashboard/customers/store");
}
</script>
