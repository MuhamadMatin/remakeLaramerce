<template>
  <!-- Layout -->
  <component
    :is="canAccessDashboard ? DashboardLayout : StorefrontLayout"
    class="min-h-screen bg-canvas text-ink flex flex-col font-sans"
  >
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main
        class="flex-1 w-full min-w-0 p-4 md:p-6 lg:p-10 flex flex-col gap-6 md:gap-8"
        :class="{ 'max-w-5xl mx-auto': !canAccessDashboard }"
      >
        <!-- Header -->
        <div
          class="flex flex-col gap-4 pb-4 border-b border-subtle md:flex-row md:items-center md:justify-between md:pb-6"
        >
          <div class="flex flex-col gap-1">
            <div class="flex items-center gap-3">
              <h1
                class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
              >
                Account Profile
              </h1>
              <Badge v-if="roleName" :label="roleName" variant="default" />
            </div>
            <p class="text-sm text-ink-muted">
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
              class="inline-flex items-center gap-2 rounded-lg border border-input bg-surface px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors"
            >
              <Icon icon="lucide:arrow-left" class="w-4 h-4" />
              <span>Back to Store</span>
            </Link>
            <Link
              href="/logout"
              method="post"
              as="button"
              class="inline-flex items-center gap-2 rounded-lg border border-danger-border bg-surface px-4 py-2 text-sm font-medium text-danger hover:bg-danger-surface transition-colors cursor-pointer"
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
                ? 'bg-elevated text-ink'
                : 'text-ink-secondary hover:text-ink hover:bg-hover'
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
                ? 'bg-elevated text-ink'
                : 'text-ink-secondary hover:text-ink hover:bg-hover'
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
                ? 'bg-elevated text-ink'
                : 'text-ink-secondary hover:text-ink hover:bg-hover'
            "
          >
            Appearance
          </button>
        </nav>

        <!-- Body -->
        <div class="flex flex-col gap-8 md:flex-row md:gap-12 lg:gap-16">
          <!-- Content -->
          <div class="flex-1 w-full max-w-2xl">
            <!-- Profile -->
            <div v-show="activeTab === 'profile'" class="flex flex-col gap-8">
              <div class="flex flex-col gap-6">
                <div class="flex flex-col gap-0.5">
                  <h2 class="text-base font-semibold text-heading">Profile</h2>
                  <p class="text-sm text-ink-muted">
                    Update your name and email address
                  </p>
                </div>

                <form
                  @submit.prevent="submitProfile"
                  class="flex flex-col gap-4"
                >
                  <!-- Name -->
                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-ink-label"
                      >Name</label
                    >
                    <input
                      v-model="profileForm.name"
                      type="text"
                      required
                      placeholder="Your name"
                      class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus transition-all"
                    />
                  </div>

                  <!-- Email -->
                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-ink-label"
                      >Email</label
                    >
                    <input
                      v-model="profileForm.email"
                      type="email"
                      required
                      placeholder="name@example.com"
                      class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus transition-all"
                    />
                  </div>

                  <!-- Save -->
                  <div class="flex justify-end">
                    <button
                      type="submit"
                      :disabled="profileForm.processing"
                      class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-ink hover:bg-primary-hover active:bg-primary-active focus:outline-none focus:ring-2 focus:ring-focus focus:ring-offset-2 focus:ring-offset-canvas transition-colors cursor-pointer disabled:opacity-50"
                    >
                      Save
                    </button>
                  </div>
                </form>
              </div>

              <!-- Delete account -->
              <div class="flex flex-col gap-4 pt-6 border-t border-subtle">
                <div class="flex flex-col gap-0.5">
                  <h2 class="text-base font-semibold text-heading">
                    Delete account
                  </h2>
                  <p class="text-sm text-ink-muted">
                    Delete your account and all of its resources
                  </p>
                </div>

                <div class="flex justify-end">
                  <button
                    type="button"
                    @click="deleteAccount"
                    class="inline-flex items-center justify-center rounded-lg bg-danger-solid px-4 py-2 text-sm font-medium text-danger-ink hover:bg-danger-solid-hover focus:outline-none focus:ring-2 focus:ring-danger-solid focus:ring-offset-2 focus:ring-offset-canvas transition-colors cursor-pointer"
                  >
                    Delete account
                  </button>
                </div>
              </div>
            </div>

            <!-- Password -->
            <div v-show="activeTab === 'password'" class="flex flex-col gap-6">
              <div class="flex flex-col gap-0.5">
                <h2 class="text-base font-semibold text-heading">Password</h2>
                <p class="text-sm text-ink-muted">
                  Ensure your account is using a secure password
                </p>
              </div>

              <form
                @submit.prevent="submitPassword"
                class="flex flex-col gap-4"
              >
                <!-- Current password -->
                <div class="flex flex-col gap-1.5">
                  <label class="text-sm font-medium text-ink-label">
                    Current Password
                  </label>
                  <div class="relative">
                    <input
                      v-model="passwordForm.currentPassword"
                      :type="showCurrentPassword ? 'text' : 'password'"
                      placeholder="••••••••"
                      class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-input bg-input text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus transition-all"
                    />
                    <button
                      type="button"
                      @click="showCurrentPassword = !showCurrentPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-subtle hover:text-ink-secondary transition-colors cursor-pointer"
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
                  <label class="text-sm font-medium text-ink-label">
                    New Password
                  </label>
                  <div class="relative">
                    <input
                      v-model="passwordForm.newPassword"
                      :type="showNewPassword ? 'text' : 'password'"
                      placeholder="••••••••"
                      class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-input bg-input text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus transition-all"
                    />
                    <button
                      type="button"
                      @click="showNewPassword = !showNewPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-subtle hover:text-ink-secondary transition-colors cursor-pointer"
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
                  <label class="text-sm font-medium text-ink-label">
                    Confirm Password
                  </label>
                  <div class="relative">
                    <input
                      v-model="passwordForm.confirmPassword"
                      :type="showConfirmPassword ? 'text' : 'password'"
                      placeholder="••••••••"
                      class="w-full pl-3.5 pr-10 py-2 rounded-lg border border-input bg-input text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus transition-all"
                    />
                    <button
                      type="button"
                      @click="showConfirmPassword = !showConfirmPassword"
                      class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-subtle hover:text-ink-secondary transition-colors cursor-pointer"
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
                    class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-ink hover:bg-primary-hover active:bg-primary-active focus:outline-none focus:ring-2 focus:ring-focus focus:ring-offset-2 focus:ring-offset-canvas transition-colors cursor-pointer"
                  >
                    Save
                  </button>
                </div>
              </form>
            </div>

            <!-- Appearance -->
            <div
              v-show="activeTab === 'appearance'"
              class="flex flex-col gap-6"
            >
              <div class="flex flex-col gap-0.5">
                <h2 class="text-base font-semibold text-heading">
                  Appearance
                </h2>
                <p class="text-sm text-ink-muted">
                  Choose between Light, Dark, OLED true black, or follow your
                  system setting
                </p>
              </div>

              <!-- Options -->
              <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
                <!-- Light -->
                <button
                  type="button"
                  @click="setTheme('light')"
                  class="flex flex-col items-center gap-2.5 p-3.5 rounded-xl border-2 transition-all cursor-pointer"
                  :class="
                    themePreference === 'light'
                      ? 'border-focus bg-elevated'
                      : 'border-strong bg-surface hover:bg-hover'
                  "
                >
                  <div
                    class="w-full h-16 rounded-lg bg-white border border-gray-200 shadow-xs p-2 flex flex-col justify-between"
                  >
                    <div class="flex items-center justify-between">
                      <span class="h-2 w-10 rounded bg-gray-900" />
                      <Icon icon="lucide:sun" class="w-3.5 h-3.5 text-gray-700" />
                    </div>
                    <div class="flex flex-col gap-1">
                      <span class="h-1.5 w-full rounded bg-gray-200" />
                      <span class="h-1.5 w-2/3 rounded bg-gray-100" />
                    </div>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <span class="text-xs font-semibold text-ink">Light</span>
                  </div>
                </button>

                <!-- Dark -->
                <button
                  type="button"
                  @click="setTheme('dark')"
                  class="flex flex-col items-center gap-2.5 p-3.5 rounded-xl border-2 transition-all cursor-pointer"
                  :class="
                    themePreference === 'dark'
                      ? 'border-focus bg-elevated'
                      : 'border-strong bg-surface hover:bg-hover'
                  "
                >
                  <div
                    class="w-full h-16 rounded-lg bg-slate-900 border border-slate-700 shadow-xs p-2 flex flex-col justify-between"
                  >
                    <div class="flex items-center justify-between">
                      <span class="h-2 w-10 rounded bg-slate-100" />
                      <Icon icon="lucide:moon" class="w-3.5 h-3.5 text-slate-300" />
                    </div>
                    <div class="flex flex-col gap-1">
                      <span class="h-1.5 w-full rounded bg-slate-700" />
                      <span class="h-1.5 w-2/3 rounded bg-slate-800" />
                    </div>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <span class="text-xs font-semibold text-ink">Dark</span>
                  </div>
                </button>

                <!-- OLED -->
                <button
                  type="button"
                  @click="setTheme('oled')"
                  class="flex flex-col items-center gap-2.5 p-3.5 rounded-xl border-2 transition-all cursor-pointer"
                  :class="
                    themePreference === 'oled'
                      ? 'border-focus bg-elevated'
                      : 'border-strong bg-surface hover:bg-hover'
                  "
                >
                  <div
                    class="w-full h-16 rounded-lg bg-black border border-zinc-800 shadow-xs p-2 flex flex-col justify-between"
                  >
                    <div class="flex items-center justify-between">
                      <span class="h-2 w-10 rounded bg-zinc-300" />
                      <Icon icon="lucide:contrast" class="w-3.5 h-3.5 text-zinc-400" />
                    </div>
                    <div class="flex flex-col gap-1">
                      <span class="h-1.5 w-full rounded bg-zinc-800" />
                      <span class="h-1.5 w-2/3 rounded bg-zinc-900" />
                    </div>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <span class="text-xs font-semibold text-ink">OLED</span>
                  </div>
                </button>

                <!-- System -->
                <button
                  type="button"
                  @click="setTheme('system')"
                  class="flex flex-col items-center gap-2.5 p-3.5 rounded-xl border-2 transition-all cursor-pointer"
                  :class="
                    themePreference === 'system'
                      ? 'border-focus bg-elevated'
                      : 'border-strong bg-surface hover:bg-hover'
                  "
                >
                  <div
                    class="w-full h-16 rounded-lg bg-gradient-to-r from-white via-gray-200 to-slate-900 border border-gray-300 shadow-xs p-2 flex flex-col justify-between"
                  >
                    <div class="flex items-center justify-between">
                      <span class="h-2 w-8 rounded bg-gray-900" />
                      <Icon icon="lucide:monitor" class="w-3.5 h-3.5 text-slate-200" />
                    </div>
                    <div class="flex flex-col gap-1">
                      <span class="h-1.5 w-full rounded bg-gray-400/70" />
                      <span class="h-1.5 w-2/3 rounded bg-gray-500/60" />
                    </div>
                  </div>
                  <div class="flex items-center gap-1.5">
                    <span class="text-xs font-semibold text-ink">System</span>
                  </div>
                </button>
              </div>

              <p class="text-xs text-ink-muted">
                Active mode:
                <span class="font-semibold text-ink-strong capitalize">{{
                  resolvedTheme
                }}</span>
                <span v-if="themePreference === 'system'">
                  (follows OS preference)
                </span>
              </p>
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
import { useTheme } from "../../useTheme.js";

// Props
const props = defineProps({
  user: {
    type: Object,
    default: () => ({}),
  },
});

// Permissions & theme
const { canAccessDashboard, roleName } = usePermission();
const { themePreference, resolvedTheme, setTheme } = useTheme();

// State
const activeTab = ref("profile");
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
    buttonsStyling: false,
    customClass: {
      confirmButton:
        "rounded-lg bg-danger-solid px-4 py-2 text-sm font-medium text-danger-ink hover:bg-danger-solid-hover transition-colors cursor-pointer",
      cancelButton:
        "rounded-lg border border-strong bg-elevated px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors cursor-pointer",
    },
    confirmButtonText: "Yes, delete it",
  }).then((result) => {
    if (result.isConfirmed) {
      Swal.fire({
        title: "Deleted",
        text: "Your account has been deleted.",
        icon: "success",
        buttonsStyling: false,
        customClass: {
          confirmButton:
            "rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-ink hover:bg-primary-hover transition-colors cursor-pointer",
        },
      });
    }
  });
}
</script>
