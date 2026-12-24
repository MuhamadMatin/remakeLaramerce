<template>
  <div
    class="min-h-screen bg-canvas flex flex-col justify-center items-center py-10 sm:py-16 px-4 sm:px-6 lg:px-8 font-sans"
  >
    <!-- Header Section -->
    <div class="text-center mb-6 sm:mb-8 w-full max-w-md">
      <!-- Logo / Brand -->
      <a
        href="/"
        class="inline-flex items-center justify-center gap-2 mb-4 group"
      >
        <Icon
          icon="lucide:store"
          class="w-8 h-8 text-heading transition-transform"
        />
        <p class="text-heading font-bold text-2xl tracking-tight">Store</p>
      </a>

      <!-- Title & Subtitle -->
      <h1 class="text-2xl sm:text-3xl font-bold text-heading tracking-tight">
        Create an account
      </h1>
      <p class="text-sm text-ink-muted mt-2">
        Already have an account?
        <Link
          href="/login"
          class="font-medium text-ink hover:text-ink-secondary hover:underline transition-colors ml-0.5"
        >
          Log in
        </Link>
      </p>
    </div>

    <!-- Register Card -->
    <div
      class="w-full max-w-md bg-surface rounded-2xl border border-subtle oled:border-strong shadow-sm p-6 sm:p-8"
    >
      <!-- Google -->
      <a
        href="oauth/google"
        class="flex items-center justify-center gap-2 py-2.5 px-4 bg-surface hover:bg-hover active:bg-elevated border border-strong rounded-lg text-sm font-medium text-ink-label transition-colors shadow-2xs cursor-pointer"
      >
        <Icon icon="logos:google-icon" class="w-4 h-4" />
        <span>Google</span>
      </a>

      <!-- Divider -->
      <div class="relative my-6 text-center">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
          <div class="w-full border-t border-strong"></div>
        </div>
        <span
          class="relative bg-surface px-3 text-xs text-ink-subtle font-medium tracking-wide"
        >
          Or continue with
        </span>
      </div>

      <form @submit.prevent="submit" class="space-y-4 sm:space-y-5">
        <!-- Name Field -->
        <div>
          <label
            for="name"
            class="block text-sm font-semibold text-ink-label mb-1.5"
          >
            Full Name
          </label>
          <div class="relative">
            <input
              v-model="form.name"
              type="text"
              name="name"
              required
              autocomplete="name"
              placeholder="John Doe"
              class="w-full px-3.5 py-2.5 bg-input border border-input rounded-lg text-sm text-ink placeholder-subtle focus:outline-none focus:ring-2 focus:ring-focus focus:border-focus transition-colors"
              :class="{ 'border-danger': form.errors.name }"
            />
          </div>
          <p class="mt-1 text-xs text-danger" v-if="form.errors.name">
            {{ form.errors.name }}
          </p>
        </div>

        <!-- Username Field -->
        <div>
          <label
            for="username"
            class="block text-sm font-semibold text-ink-label mb-1.5"
          >
            Username
          </label>
          <div class="relative">
            <input
              v-model="form.username"
              type="text"
              name="username"
              required
              autocomplete="username"
              placeholder="John Doe"
              class="w-full px-3.5 py-2.5 bg-input border border-input rounded-lg text-sm text-ink placeholder-subtle focus:outline-none focus:ring-2 focus:ring-focus focus:border-focus transition-colors"
              :class="{ 'border-danger': form.errors.username }"
            />
          </div>
          <p class="mt-1 text-xs text-danger" v-if="form.errors.username">
            {{ form.errors.username }}
          </p>
        </div>

        <!-- Email Field -->
        <div>
          <label
            for="email"
            class="block text-sm font-semibold text-ink-label mb-1.5"
          >
            Email Address
          </label>
          <div class="relative">
            <input
              v-model="form.email"
              type="email"
              name="email"
              required
              autocomplete="email"
              placeholder="name@example.com"
              class="w-full px-3.5 py-2.5 bg-input border border-input rounded-lg text-sm text-ink placeholder-subtle focus:outline-none focus:ring-2 focus:ring-focus focus:border-focus transition-colors"
              :class="{ 'border-danger': form.errors.email }"
            />
          </div>
          <p class="mt-1 text-xs text-danger" v-if="form.errors.email">
            {{ form.errors.email }}
          </p>
        </div>

        <!-- Password Field -->
        <div>
          <label
            for="password"
            class="block text-sm font-semibold text-ink-label mb-1.5"
          >
            Password
          </label>
          <div class="relative">
            <input
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              name="password"
              required
              autocomplete="new-password"
              placeholder="••••••••"
              class="w-full pl-3.5 pr-10 py-2.5 bg-input border border-input rounded-lg text-sm text-ink placeholder-subtle focus:outline-none focus:ring-2 focus:ring-focus focus:border-focus transition-colors"
              :class="{ 'border-danger': form.errors.password }"
            />
            <button
              type="button"
              @click="showPassword = !showPassword"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-subtle hover:text-ink-secondary transition-colors cursor-pointer"
              tabindex="-1"
              aria-label="Toggle password visibility"
            >
              <Icon
                :icon="showPassword ? 'lucide:eye-off' : 'lucide:eye'"
                class="w-4 h-4"
              />
            </button>
          </div>
          <p class="mt-1 text-xs text-danger" v-if="form.errors.password">
            {{ form.errors.password }}
          </p>
        </div>

        <!-- Confirm Password Field -->
        <div>
          <label
            for="password_confirmation"
            class="block text-sm font-semibold text-ink-label mb-1.5"
          >
            Confirm Password
          </label>
          <div class="relative">
            <input
              v-model="form.password_confirmation"
              :type="showConfirmPassword ? 'text' : 'password'"
              name="password_confirmation"
              required
              autocomplete="new-password"
              placeholder="••••••••"
              class="w-full pl-3.5 pr-10 py-2.5 bg-input border border-input rounded-lg text-sm text-ink placeholder-subtle focus:outline-none focus:ring-2 focus:ring-focus focus:border-focus transition-colors"
              :class="{ 'border-danger': form.errors.password_confirmation }"
            />
            <button
              type="button"
              @click="showConfirmPassword = !showConfirmPassword"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-ink-subtle hover:text-ink-secondary transition-colors cursor-pointer"
              tabindex="-1"
              aria-label="Toggle confirm password visibility"
            >
              <Icon
                :icon="showConfirmPassword ? 'lucide:eye-off' : 'lucide:eye'"
                class="w-4 h-4"
              />
            </button>
          </div>
          <p
            class="mt-1 text-xs text-danger"
            v-if="form.errors.password_confirmation"
          >
            {{ form.errors.password_confirmation }}
          </p>
        </div>

        <!-- Terms and Privacy Agreement -->
        <div class="flex items-start gap-2.5 pt-1">
          <input
            v-model="form.terms"
            type="checkbox"
            required
            class="w-4 h-4 mt-0.5 rounded border-input accent-primary focus:ring-focus cursor-pointer flex-shrink-0"
          />
          <label
            for="terms"
            class="text-xs sm:text-sm text-ink-secondary leading-relaxed cursor-pointer select-none"
          >
            I agree to the
            <Link
              href="/terms"
              class="text-ink hover:text-ink-secondary hover:underline"
              >Terms of Service</Link
            >
            and
            <Link
              href="/privacy"
              class="text-ink hover:text-ink-secondary hover:underline"
              >Privacy Policy</Link
            >.
          </label>
        </div>

        <!-- Sign Up Submit Button -->
        <div class="pt-2">
          <button
            type="submit"
            :disabled="form.processing"
            class="w-full bg-primary hover:bg-primary-hover active:bg-primary-active text-primary-ink font-semibold py-2.5 sm:py-3 px-4 rounded-lg text-sm sm:text-base transition-colors duration-150 shadow-sm cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed flex items-center justify-center gap-2"
          >
            <Icon
              v-if="form.processing"
              icon="eos-icons:loading"
              class="w-4 h-4"
            />
            <p>
              {{ form.processing ? "Creating account..." : "Create Account" }}
            </p>
          </button>
        </div>
      </form>
    </div>

    <!-- Back to Home -->
    <div class="mt-6 text-center">
      <Link
        href="/"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-ink hover:text-ink-secondary hover:underline transition-colors"
      >
        <p>&larr;</p>
        <p>Back to Home</p>
      </Link>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from "vue";
import { Icon } from "@iconify/vue";
import { Link, useForm } from "@inertiajs/vue3";

const form = useForm({
  name: "",
  username: "",
  email: "",
  password: "",
  password_confirmation: "",
  terms: false,
});

const showPassword = ref(false);
const showConfirmPassword = ref(false);

// Submit
function submit() {
  form.post("/register/store");
}
</script>
