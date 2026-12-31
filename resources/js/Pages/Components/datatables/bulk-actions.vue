<template>
  <!-- Bulk actions -->
  <div v-if="selectedKeys.length > 0" ref="wrapperRef" class="relative">
    <button
      type="button"
      class="inline-flex items-center gap-2 rounded-lg border border-strong bg-surface px-4 py-2 text-sm font-medium text-ink-label shadow-xs transition hover:bg-hover cursor-pointer"
      @click="emit('toggle')"
    >
      <Icon icon="lucide:ellipsis-vertical" class="h-4 w-4 text-ink-subtle" />
      <p>Bulk actions</p>
    </button>

    <!-- Popup -->
    <div
      v-show="isOpen"
      class="absolute left-0 z-30 mt-2 w-56 origin-top-left rounded-xl border border-strong bg-surface p-1.5 shadow-xl"
    >
      <button
        v-if="deletable"
        type="button"
        class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-danger transition-colors hover:bg-danger-surface active:bg-danger-solid active:text-danger-ink cursor-pointer"
        @click="handleBulkDelete"
      >
        <Icon icon="lucide:trash-2" class="h-4 w-4" />
        <p>Delete selected</p>
      </button>

      <button
        v-if="canHardDelete"
        type="button"
        class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-semibold text-hard-danger transition-colors hover:bg-hard-danger-surface active:bg-hard-danger-solid active:text-danger-ink cursor-pointer"
        @click="handleBulkHardDelete"
      >
        <Icon icon="lucide:shield-x" class="h-4 w-4" />
        <p>Hard delete selected</p>
      </button>

      <button
        v-if="hasBulkResetPassword"
        type="button"
        class="flex w-full items-center gap-2.5 rounded-lg px-3.5 py-2 text-sm font-medium text-warning transition-colors hover:bg-warning-surface active:bg-warning-solid active:text-warning-ink cursor-pointer"
        @click="handleBulkResetPassword"
      >
        <Icon icon="lucide:key-round" class="h-4 w-4" />
        <p>Reset password selected</p>
      </button>

      <slot name="bulk-actions" :selected="selectedKeys" />
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from "vue";
import { Icon } from "@iconify/vue";

// Props
const props = defineProps({
  selectedKeys: {
    type: Array,
    default: () => [],
  },
  isOpen: {
    type: Boolean,
    default: false,
  },
  deletable: {
    type: Boolean,
    default: true,
  },
  isAdmin: {
    type: Boolean,
    default: false,
  },
  hardDeletable: {
    type: Boolean,
    default: true,
  },
  bulkHardDeleteRoute: {
    type: String,
    default: "",
  },
  bulkResetPasswordRoute: {
    type: String,
    default: "",
  },
});

// Emits
const emit = defineEmits({
  toggle: null,
  close: null,
  "bulk-delete": null,
  "bulk-hard-delete": null,
  "bulk-reset-password": null,
});

// State
const wrapperRef = ref(null);

const canHardDelete = computed(
  () =>
    props.isAdmin &&
    (Boolean(props.bulkHardDeleteRoute) || props.hardDeletable),
);

const hasBulkResetPassword = computed(() =>
  Boolean(props.bulkResetPasswordRoute),
);

// Handlers
function handleBulkDelete() {
  emit("close");
  emit("bulk-delete");
}

function handleBulkHardDelete() {
  emit("close");
  emit("bulk-hard-delete");
}

function handleBulkResetPassword() {
  emit("close");
  emit("bulk-reset-password");
}

// Outside click
function handleDocumentClick(clickEvent) {
  if (
    props.isOpen &&
    wrapperRef.value &&
    !wrapperRef.value.contains(clickEvent.target)
  ) {
    emit("close");
  }
}

onMounted(() => {
  document.addEventListener("click", handleDocumentClick);
});

onUnmounted(() => {
  document.removeEventListener("click", handleDocumentClick);
});
</script>
