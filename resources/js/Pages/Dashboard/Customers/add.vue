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
            href="/dashboard/customers"
            class="hover:text-gray-900 transition-colors"
          >
            Customers
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <p class="text-gray-700 font-medium">Create</p>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-1">
          <h1
            class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl"
          >
            Create Customer
          </h1>
          <p class="text-xs text-gray-500 md:text-sm">
            Tambahkan akun pelanggan baru. Setelah dibuat, data akun bersifat read-only pada halaman Customer dan alamat dapat dikelola di halaman Detail.
          </p>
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
                    placeholder="Nama lengkap customer"
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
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
                    placeholder="username_customer"
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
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
                    placeholder="customer@example.com"
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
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
                    placeholder="08xxxxxxxxxx"
                    class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900 transition-all"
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

              <!-- Role info -->
              <div class="flex flex-col gap-1.5 md:col-span-2">
                <label class="text-sm font-medium text-gray-800"> Role </label>
                <div
                  class="rounded-lg border border-gray-200 bg-gray-50 px-3.5 py-2 text-sm text-gray-600"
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
