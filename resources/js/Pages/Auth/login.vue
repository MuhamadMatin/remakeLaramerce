<template>
  <!-- Container -->
  <div
    class="flex min-h-screen flex-col items-center justify-center bg-canvas px-4 py-10 font-sans md:px-6 md:py-16 lg:px-8"
  >
    <!-- Header -->
    <div class="mb-6 w-full max-w-md text-center md:mb-8">
      <!-- Logo -->
      <a href="/" class="mb-4 inline-flex items-center justify-center gap-2">
        <Icon icon="lucide:store" class="h-8 w-8 text-heading" />
        <span class="text-2xl font-bold tracking-tight text-heading">
          Store
        </span>
      </a>

      <!-- Title -->
      <h1 class="text-2xl font-bold tracking-tight text-heading md:text-3xl">
        Welcome back
      </h1>
      <p class="mt-2 text-sm text-ink-muted">
        Don't have an account?
        <Link
          href="/register"
          class="ml-0.5 font-medium text-ink transition-colors hover:text-ink-secondary hover:underline"
        >
          Sign up
        </Link>
      </p>
    </div>

    <!-- Card -->
    <div
      class="w-full max-w-md rounded-2xl border border-subtle oled:border-strong bg-surface p-6 shadow-sm md:p-8"
    >
      <!-- Google -->
      <a
        href="/oauth/google"
        class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-strong bg-surface px-4 py-2.5 text-sm font-medium text-ink-label shadow-2xs transition-colors hover:bg-hover active:bg-elevated"
      >
        <Icon icon="logos:google-icon" class="h-4 w-4" />
        <span>Google</span>
      </a>

      <!-- Divider -->
      <div class="relative my-6 text-center">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
          <div class="w-full border-t border-strong"></div>
        </div>
        <span
          class="relative bg-surface px-3 text-xs font-medium tracking-wide text-ink-subtle"
        >
          Or continue with
        </span>
      </div>

      <!-- Form -->
      <form @submit.prevent="submit" class="space-y-4 md:space-y-5">
        <!-- Username -->
        <div>
          <label class="mb-1.5 block text-sm font-semibold text-ink-label">
            Username
          </label>
          <div class="relative">
            <input
              v-model="form.username"
              type="text"
              name="username"
              required
              autocomplete="username"
              placeholder="admin"
              class="w-full rounded-lg border border-input bg-input px-3.5 py-2.5 text-sm text-ink placeholder-subtle transition-colors focus:border-focus focus:ring-2 focus:ring-focus focus:outline-none"
              :class="{ 'border-danger': form.errors.username }"
            />
          </div>
          <p v-if="form.errors.username" class="mt-1 text-xs text-danger">
            {{ form.errors.username }}
          </p>
        </div>

        <!-- Password -->
        <div>
          <label class="mb-1.5 block text-sm font-semibold text-ink-label">
            Password
          </label>
          <div class="relative">
            <input
              v-model="form.password"
              :type="showPassword ? 'text' : 'password'"
              name="password"
              required
              autocomplete="current-password"
              placeholder="••••••••"
              class="w-full rounded-lg border border-input bg-input py-2.5 pr-10 pl-3.5 text-sm text-ink placeholder-subtle transition-colors focus:border-focus focus:ring-2 focus:ring-focus focus:outline-none"
              :class="{ 'border-danger': form.errors.password }"
            />
            <button
              type="button"
              class="absolute top-1/2 right-3 -translate-y-1/2 cursor-pointer text-ink-subtle transition-colors hover:text-ink-secondary"
              tabindex="-1"
              aria-label="Toggle password visibility"
              @click="showPassword = !showPassword"
            >
              <Icon
                :icon="showPassword ? 'lucide:eye-off' : 'lucide:eye'"
                class="h-4 w-4"
              />
            </button>
          </div>
          <p v-if="form.errors.password" class="mt-1 text-xs text-danger">
            {{ form.errors.password }}
          </p>
        </div>

        <!-- Actions -->
        <div class="flex items-center justify-between pt-1">
          <label class="flex cursor-pointer items-center gap-2 select-none">
            <input
              v-model="form.remember"
              type="checkbox"
              name="remember"
              class="h-4 w-4 cursor-pointer rounded border-input accent-primary focus:ring-focus"
            />
            <span class="text-sm text-ink-secondary">Remember me</span>
          </label>

          <Link
            href="/forgot-password"
            class="text-sm font-medium text-ink transition-colors hover:text-ink-secondary hover:underline"
          >
            Forgot password?
          </Link>
        </div>

        <!-- Submit -->
        <div class="pt-2">
          <button
            type="submit"
            :disabled="form.processing"
            class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-ink shadow-sm transition-colors duration-150 hover:bg-primary-hover active:bg-primary-active disabled:cursor-not-allowed disabled:opacity-60 md:py-3 md:text-base"
          >
            <Icon
              v-if="form.processing"
              icon="eos-icons:loading"
              class="h-4 w-4"
            />
            <span>{{ form.processing ? "Signing in..." : "Sign In" }}</span>
          </button>
        </div>
      </form>
    </div>

    <!-- Navigation -->
    <div class="mt-6 flex flex-col items-center gap-2 text-center">
      <Link
        href="/login2"
        class="inline-flex items-center gap-1.5 text-xs font-medium text-danger transition-colors hover:text-hard-danger hover:underline md:text-sm"
      >
        <Icon icon="lucide:shield-alert" class="h-4 w-4" />
        <p>/login2</p>
      </Link>
      <Link
        href="/"
        class="inline-flex items-center gap-1.5 text-sm font-medium text-ink transition-colors hover:text-ink-secondary hover:underline"
      >
        <span>&larr;</span>
        <span>Back to Home</span>
      </Link>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from "vue";
import { Icon } from "@iconify/vue";
import { Link, useForm } from "@inertiajs/vue3";

// State
const form = useForm({
  username: "",
  password: "",
  remember: false,
});

const showPassword = ref(false);

// Submit
function submit() {
  form.post("/login/store");
}
</script>
