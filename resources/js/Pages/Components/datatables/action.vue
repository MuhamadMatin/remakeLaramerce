<template>
  <!-- Actions cell -->
  <td
    class="sticky right-0 z-10 whitespace-nowrap px-3 py-3 text-right transition-colors shadow-2xs md:px-4 md:py-3.5 lg:px-6 lg:py-4"
    :class="isSelected ? 'bg-elevated' : 'bg-surface group-hover:bg-hover'"
  >
    <!-- Mobile dropdown -->
    <div ref="menuWrapperRef" class="relative inline-block text-left md:hidden">
      <button
        type="button"
        class="rounded-lg p-2 text-ink-subtle transition hover:bg-elevated hover:text-ink-secondary cursor-pointer"
        aria-label="Row actions"
        @click="emit('toggle-menu')"
      >
        <Icon icon="lucide:ellipsis-vertical" class="h-5 w-5" />
      </button>

      <transition
        enter-active-class="transition duration-150 ease-out"
        enter-from-class="scale-95 opacity-0"
        enter-to-class="scale-100 opacity-100"
        leave-active-class="transition duration-100 ease-in"
        leave-from-class="scale-100 opacity-100"
        leave-to-class="scale-95 opacity-0"
      >
        <div
          v-show="isMenuOpen"
          class="absolute right-0 z-30 mt-1 w-48 origin-top-right rounded-xl border border-strong bg-surface p-1.5 shadow-2xl"
        >
          <slot name="row-actions-mobile" :row="row">
            <Link
              v-if="editResolved.url"
              :href="editResolved.url"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-info whitespace-nowrap transition-colors hover:bg-info-surface active:bg-info-solid active:text-info-ink cursor-pointer"
              @click="handleEditClick"
            >
              <Icon icon="lucide:pencil" class="h-4 w-4" />
              Edit
            </Link>
            <button
              v-if="resetPasswordResolved.url"
              type="button"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-warning whitespace-nowrap transition-colors hover:bg-warning-surface active:bg-warning-solid active:text-warning-ink cursor-pointer"
              @click="handleResetPassword"
            >
              <Icon icon="lucide:key-round" class="h-4 w-4" />
              Reset Password
            </button>
            <button
              v-if="deleteResolved.url"
              type="button"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-danger whitespace-nowrap transition-colors hover:bg-danger-surface active:bg-danger-solid active:text-danger-ink cursor-pointer"
              @click="handleDelete"
            >
              <Icon icon="lucide:trash-2" class="h-4 w-4" />
              Delete
            </button>
            <button
              v-if="canHardDelete"
              type="button"
              class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-semibold text-hard-danger whitespace-nowrap transition-colors hover:bg-hard-danger-surface active:bg-hard-danger-solid active:text-danger-ink cursor-pointer"
              @click="handleHardDelete"
            >
              <Icon icon="lucide:shield-x" class="h-4 w-4" />
              Hard Delete
            </button>
          </slot>
        </div>
      </transition>
    </div>

    <!-- Desktop inline -->
    <div class="hidden items-center justify-end gap-2 md:flex">
      <slot name="row-actions" :row="row">
        <Link
          v-if="editResolved.url"
          :href="editResolved.url"
          class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-info whitespace-nowrap transition-colors hover:bg-info-surface active:bg-info-solid active:text-info-ink"
          title="Edit"
          @click="handleEditClick"
        >
          <Icon icon="lucide:pencil" class="h-4 w-4 shrink-0" />
          <span>Edit</span>
        </Link>
        <button
          v-if="resetPasswordResolved.url"
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-warning whitespace-nowrap transition-colors hover:bg-warning-surface active:bg-warning-solid active:text-warning-ink cursor-pointer"
          title="Reset Password"
          @click="handleResetPassword"
        >
          <Icon icon="lucide:key-round" class="h-4 w-4 shrink-0" />
          <span>Reset Password</span>
        </button>
        <button
          v-if="deleteResolved.url"
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-medium text-danger whitespace-nowrap transition-colors hover:bg-danger-surface active:bg-danger-solid active:text-danger-ink cursor-pointer"
          title="Delete"
          @click="handleDelete"
        >
          <Icon icon="lucide:trash-2" class="h-4 w-4 shrink-0" />
          <span>Delete</span>
        </button>
        <button
          v-if="canHardDelete"
          type="button"
          class="inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-semibold text-hard-danger whitespace-nowrap transition-colors hover:bg-hard-danger-surface active:bg-hard-danger-solid active:text-danger-ink cursor-pointer"
          title="Hard Delete (Permanen)"
          @click="handleHardDelete"
        >
          <Icon icon="lucide:shield-x" class="h-4 w-4 shrink-0" />
          <span>Hard Delete</span>
        </button>
      </slot>
    </div>
  </td>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { Link } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";

// Props
const props = defineProps({
  row: {
    type: Object,
    required: true,
  },
  rowKey: {
    type: String,
    default: "id",
  },
  isSelected: {
    type: Boolean,
    default: false,
  },
  isMenuOpen: {
    type: Boolean,
    default: false,
  },
  isAdmin: {
    type: Boolean,
    default: false,
  },
  hardDeletable: {
    type: Boolean,
    default: true,
  },
  editRoute: {
    type: [String, Function],
    default: null,
  },
  deleteRoute: {
    type: [String, Function],
    default: null,
  },
  hardDeleteRoute: {
    type: [String, Function],
    default: null,
  },
  resetPasswordRoute: {
    type: [String, Function],
    default: null,
  },
});

// Emits
const emit = defineEmits({
  "toggle-menu": null,
  "close-menu": null,
  delete: null,
  "hard-delete": null,
  "reset-password": null,
  log: null,
});

// State
const menuWrapperRef = ref(null);

// Route resolver
function resolveRouteWithParams(routeTemplate, rowItem) {
  if (typeof routeTemplate === "function") {
    return { url: routeTemplate(rowItem), missingParams: [] };
  }
  if (typeof routeTemplate !== "string" || routeTemplate.trim() === "") {
    return { url: null, missingParams: [] };
  }

  const missingParams = [];
  const targetUrl = routeTemplate.replace(
    /:([a-zA-Z0-9_]+)/g,
    (match, paramName) => {
      let resolvedValue = rowItem?.[paramName];
      if (resolvedValue === undefined || resolvedValue === null) {
        if (paramName === "id") {
          resolvedValue = rowItem?.[props.rowKey];
        } else if (
          (paramName === "slug" || paramName === "username") &&
          rowItem?.[props.rowKey] !== undefined
        ) {
          resolvedValue = rowItem?.[props.rowKey];
          missingParams.push(paramName);
        }
      }
      if (resolvedValue === undefined || resolvedValue === null) {
        missingParams.push(paramName);
        return match;
      }
      return resolvedValue;
    },
  );

  return { url: targetUrl, missingParams };
}

const editResolved = computed(() =>
  resolveRouteWithParams(props.editRoute, props.row),
);
const deleteResolved = computed(() =>
  resolveRouteWithParams(props.deleteRoute, props.row),
);
const hardDeleteResolved = computed(() =>
  resolveRouteWithParams(props.hardDeleteRoute, props.row),
);
const resetPasswordResolved = computed(() =>
  resolveRouteWithParams(props.resetPasswordRoute, props.row),
);

const canHardDelete = computed(
  () =>
    props.isAdmin &&
    (Boolean(hardDeleteResolved.value.url) || props.hardDeletable),
);

function reportMissingParams(actionName, resolvedResult) {
  if (resolvedResult.missingParams.length > 0) {
    emit("log", {
      level: "warn",
      source: "Action",
      action: actionName,
      message: "Parameter route tidak ditemukan pada objek baris.",
      details: {
        rowId: props.row?.[props.rowKey],
        missingParams: resolvedResult.missingParams,
        resolvedUrl: resolvedResult.url,
      },
    });
  }
}

// Handlers
function handleEditClick() {
  reportMissingParams("edit", editResolved.value);
  emit("close-menu");
}

function handleDelete() {
  reportMissingParams("delete", deleteResolved.value);
  emit("close-menu");
  emit("delete", {
    row: props.row,
    url: deleteResolved.value.url,
  });
}

function handleHardDelete() {
  reportMissingParams("hardDelete", hardDeleteResolved.value);
  emit("close-menu");
  emit("hard-delete", {
    row: props.row,
    url: hardDeleteResolved.value.url,
  });
}

function handleResetPassword() {
  reportMissingParams("resetPassword", resetPasswordResolved.value);
  emit("close-menu");
  emit("reset-password", {
    row: props.row,
    url: resetPasswordResolved.value.url,
  });
}

// Outside click
function handleDocumentClick(clickEvent) {
  if (
    props.isMenuOpen &&
    menuWrapperRef.value &&
    !menuWrapperRef.value.contains(clickEvent.target)
  ) {
    emit("close-menu");
  }
}

onMounted(() => {
  document.addEventListener("click", handleDocumentClick);
});

onUnmounted(() => {
  document.removeEventListener("click", handleDocumentClick);
});
</script>
