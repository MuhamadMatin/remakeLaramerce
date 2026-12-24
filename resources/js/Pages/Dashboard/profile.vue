<template>
  <!-- Dynamic layout based on dashboard access -->
  <component
    :is="canAccessDashboard ? DashboardLayout : StorefrontLayout"
    class="min-h-screen bg-white text-gray-900 flex flex-col font-sans"
  >
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main
        class="flex-1 w-full min-w-0 p-4 md:p-6 lg:p-10 flex flex-col gap-6 md:gap-8"
        :class="{ 'max-w-5xl mx-auto': !canAccessDashboard }"
      >
        <!-- Header -->
        <div
          class="flex flex-col gap-4 pb-4 border-b border-gray-100 md:flex-row md:items-center md:justify-between md:pb-6"
        >
          <div class="flex flex-col gap-1">
            <div class="flex items-center gap-3">
              <h1
                class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl"
              >
                Account Profile
              </h1>
              <Badge v-if="roleName" :label="roleName" variant="default" />
            </div>
            <p class="text-sm text-gray-500">
              Manage your profile and account settings
            </p>
          </div>

          <!-- Customer quick actions -->
          <div
            v-if="!canAccessDashboard"
            class="flex flex-wrap items-center justify-end gap-2"
          >
            <Link
              href="/"
              class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
            >
              <Icon icon="lucide:arrow-left" class="w-4 h-4" />
              <span>Back to Store</span>
            </Link>
            <Link
              href="/logout"
              method="post"
              as="button"
              class="inline-flex items-center gap-2 rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 transition-colors cursor-pointer"
            >
              <Icon icon="lucide:log-out" class="w-4 h-4" />
              <span>Sign out</span>
            </Link>
          </div>
        </div>

        <!-- Navigation -->
        <nav class="flex flex-row justify-center overflow-x-auto gap-1 w-full">
          <button
            type="button"
            @click="activeTab = 'profile'"
            class="px-4 py-2 rounded-lg text-sm text-left font-medium transition-colors cursor-pointer whitespace-nowrap"
            :class="
              activeTab === 'profile'
                ? 'bg-gray-100 text-gray-900'
                : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50'
            "
          >
            Profile
          </button>
          <button
            type="button"
            @click="activeTab = 'password'"
            class="px-4 py-2 rounded-lg text-sm text-left font-medium transition-colors cursor-pointer whitespace-nowrap"
            :class="
              activeTab === 'password'
                ? 'bg-gray-100 text-gray-900'
                : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50'
            "
          >
            Password
          </button>
          <button
            type="button"
            @click="activeTab = 'appearance'"
            class="px-4 py-2 rounded-lg text-sm text-left font-medium transition-colors cursor-pointer whitespace-nowrap"
            :class="
              activeTab === 'appearance'
                ? 'bg-gray-100 text-gray-900'
                : 'text-gray-600 hover:text-gray-900 hover:bg-gray-50'
            "
          >
            Appearance
          </button>
        </nav>

        <!-- Body -->
        <div class="flex flex-col gap-8 md:flex-row md:gap-12 lg:gap-16">
          <!-- Content -->
          <div class="flex-1 w-full max-w-xl">
            <!-- Profile Tab -->
            <div v-show="activeTab === 'profile'" class="flex flex-col gap-8">
              <!-- Profile section -->
              <div class="flex flex-col gap-6">
                <!-- Header -->
                <div class="flex flex-col gap-0.5">
                  <h2 class="text-base font-semibold text-gray-900">Profile</h2>
                  <p class="text-sm text-gray-500">
                    Update your name and email address
                  </p>
                </div>

                <!-- Form -->
                <form
                  @submit.prevent="submitProfile"
                  class="flex flex-col gap-4"
                >
                  <!-- Name -->
                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-gray-700"
                      >Name</label
                    >
                    <input
                      v-model="profileForm.name"
                      type="text"
                      required
                      placeholder="Your name"
                      class="w-full rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 transition-all"
                    />
                  </div>

                  <!-- Email -->
                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-gray-700"
                      >Email</label
                    >
                    <input
                      v-model="profileForm.email"
                      type="email"
                      required
                      placeholder="name@example.com"
                      class="w-full rounded-lg border border-gray-200 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 transition-all"
                    />
                  </div>

                  <!-- Save -->
                  <div class="flex justify-end">
                    <button
                      type="submit"
                      :disabled="profileForm.processing"
                      class="inline-flex items-center justify-center rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:ring-offset-2 transition-colors cursor-pointer disabled:opacity-50"
                    >
                      Save
                    </button>
                  </div>
                </form>
              </div>

              <!-- Delete account section -->
              <div class="flex flex-col gap-4 pt-6 border-t border-gray-100">
                <div class="flex flex-col gap-0.5">
                  <h2 class="text-base font-semibold text-gray-900">
                    Delete account
                  </h2>
                  <p class="text-sm text-gray-500">
                    Delete your account and all of its resources
                  </p>
                </div>

                <div class="flex justify-end">
                  <button
                    type="button"
                    @click="deleteAccount"
                    class="inline-flex items-center justify-center rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-600 focus:ring-offset-2 transition-colors cursor-pointer"
                  >
                    Delete account
                  </button>
                </div>
              </div>
            </div>

            <!-- Password Tab -->
            <div v-show="activeTab === 'password'" class="flex flex-col gap-6">
              <!-- Header -->
              <div class="flex flex-col gap-0.5">
                <h2 class="text-base font-semibold text-gray-900">Password</h2>
                <p class="text-sm text-gray-500">
                  Ensure your account is using a secure password
                </p>
              </div>

              <!-- Form -->
              <form
                @submit.prevent="submitPassword"
                class="flex flex-col gap-4"
              >
                <!-- Current password -->
                <div class="flex flex-col gap-1.5">
                  <label class="text-sm font-medium text-gray-700">
                    Current Password
                  </label>
                  <div class="relative">
                    <input
                      v-model="passwordForm.currentPassword"
                      :type="showCurrentPassword ? 'text' : 'password'"
                      placeholder="••••••••"
                      class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 transition-all"
                    />
                    <button
                      type="button"
                      @click="showCurrentPassword = !showCurrentPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors cursor-pointer"
                      tabindex="-1"
                      aria-label="Toggle current password visibility"
                    >
                      <Icon
                        :icon="
                          showCurrentPassword ? 'lucide:eye-off' : 'lucide:eye'
                        "
                        class="w-4 h-4"
                      />
                    </button>
                  </div>
                </div>

                <!-- New password -->
                <div class="flex flex-col gap-1.5">
                  <label class="text-sm font-medium text-gray-700">
                    New Password
                  </label>
                  <div class="relative">
                    <input
                      v-model="passwordForm.newPassword"
                      :type="showNewPassword ? 'text' : 'password'"
                      placeholder="••••••••"
                      class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 transition-all"
                    />
                    <button
                      type="button"
                      @click="showNewPassword = !showNewPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors cursor-pointer"
                      tabindex="-1"
                      aria-label="Toggle new password visibility"
                    >
                      <Icon
                        :icon="
                          showNewPassword ? 'lucide:eye-off' : 'lucide:eye'
                        "
                        class="w-4 h-4"
                      />
                    </button>
                  </div>
                </div>

                <!-- Confirm password -->
                <div class="flex flex-col gap-1.5">
                  <label class="text-sm font-medium text-gray-700">
                    Confirm Password
                  </label>
                  <div class="relative">
                    <input
                      v-model="passwordForm.confirmPassword"
                      :type="showConfirmPassword ? 'text' : 'password'"
                      placeholder="••••••••"
                      class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-gray-200 bg-white text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 transition-all"
                    />
                    <button
                      type="button"
                      @click="showConfirmPassword = !showConfirmPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 transition-colors cursor-pointer"
                      tabindex="-1"
                      aria-label="Toggle confirm password visibility"
                    >
                      <Icon
                        :icon="
                          showConfirmPassword ? 'lucide:eye-off' : 'lucide:eye'
                        "
                        class="w-4 h-4"
                      />
                    </button>
                  </div>
                </div>

                <!-- Save -->
                <div class="flex justify-end">
                  <button
                    type="submit"
                    class="inline-flex items-center justify-center rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-900 focus:ring-offset-2 transition-colors cursor-pointer"
                  >
                    Save
                  </button>
                </div>
              </form>
            </div>

            <!-- Appearance Tab -->
            <div
              v-show="activeTab === 'appearance'"
              class="flex flex-col gap-6"
            >
              <!-- Header -->
              <div class="flex flex-col gap-0.5">
                <h2 class="text-base font-semibold text-gray-900">
                  Appearance
                </h2>
                <p class="text-sm text-gray-500">
                  Customize your interface appearance
                </p>
              </div>

              <!-- Options -->
              <div class="grid grid-cols-3 gap-3">
                <button
                  type="button"
                  @click="themeMode = 'light'"
                  class="flex flex-col items-center gap-2 p-4 rounded-xl border-2 transition-all cursor-pointer"
                  :class="
                    themeMode === 'light'
                      ? 'border-gray-900 bg-gray-50'
                      : 'border-gray-200 hover:border-gray-300'
                  "
                >
                  <div
                    class="w-full h-16 rounded-lg bg-white border border-gray-200 shadow-xs flex items-center justify-center"
                  >
                    <span class="text-xs text-gray-400">Light</span>
                  </div>
                  <span class="text-xs font-medium text-gray-800">Light</span>
                </button>

                <button
                  type="button"
                  @click="themeMode = 'dark'"
                  class="flex flex-col items-center gap-2 p-4 rounded-xl border-2 transition-all cursor-pointer"
                  :class="
                    themeMode === 'dark'
                      ? 'border-gray-900 bg-gray-50'
                      : 'border-gray-200 hover:border-gray-300'
                  "
                >
                  <div
                    class="w-full h-16 rounded-lg bg-gray-900 border border-gray-800 shadow-xs flex items-center justify-center"
                  >
                    <span class="text-xs text-gray-400">Dark</span>
                  </div>
                  <span class="text-xs font-medium text-gray-800">Dark</span>
                </button>

                <button
                  type="button"
                  @click="themeMode = 'system'"
                  class="flex flex-col items-center gap-2 p-4 rounded-xl border-2 transition-all cursor-pointer"
                  :class="
                    themeMode === 'system'
                      ? 'border-gray-900 bg-gray-50'
                      : 'border-gray-200 hover:border-gray-300'
                  "
                >
                  <div
                    class="w-full h-16 rounded-lg bg-gradient-to-r from-white to-gray-900 border border-gray-200 shadow-xs flex items-center justify-center"
                  >
                    <span class="text-xs text-gray-500 font-bold">Auto</span>
                  </div>
                  <span class="text-xs font-medium text-gray-800">System</span>
                </button>
              </div>
            </div>
          </div>
        </div>
      </main>
    </div>
  </component>
</template>

<script setup lang="ts">
import { ref } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import DashboardLayout from "../Layouts/Dashboard/dashboard.vue";
import StorefrontLayout from "../Layouts/dashboard.vue";
import Badge from "../Components/badge.vue";
import { usePermission } from "../../usePermission.js";

// Props
const props = defineProps({
  user: {
    type: Object,
    default: () => ({}),
  },
});

// Permissions
const { canAccessDashboard, roleName } = usePermission();

// State
const activeTab = ref("profile");
const themeMode = ref("light");
const showCurrentPassword = ref(false);
const showNewPassword = ref(false);
const showConfirmPassword = ref(false);

// Profile form
const profileForm = useForm({
  name: props.user?.name ?? "",
  email: props.user?.email ?? "",
});

// Password form
const passwordForm = useForm({
  currentPassword: "",
  newPassword: "",
  confirmPassword: "",
});

// Submit profile
function submitProfile() {
  Swal.fire({
    icon: "success",
    title: "Saved",
    text: "Profile updated successfully.",
    timer: 1500,
    showConfirmButton: false,
  });
}

// Submit password
function submitPassword() {
  Swal.fire({
    icon: "success",
    title: "Saved",
    text: "Password updated successfully.",
    timer: 1500,
    showConfirmButton: false,
  });
}

// Delete account
function deleteAccount() {
  Swal.fire({
    title: "Are you sure?",
    text: "Once deleted, all of your resources and data will be permanently removed.",
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#dc2626",
    cancelButtonColor: "#6b7280",
    confirmButtonText: "Yes, delete it",
  }).then((result) => {
    if (result.isConfirmed) {
      Swal.fire("Deleted", "Your account has been deleted.", "success");
    }
  });
}
</script>
