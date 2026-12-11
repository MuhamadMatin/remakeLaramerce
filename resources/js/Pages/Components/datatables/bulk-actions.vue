<template>
  <!-- Bulk actions -->
  <div v-if="selectedKeys.length > 0" ref="wrapperRef" class="relative">
    <button
      type="button"
      class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-xs transition hover:bg-gray-50 cursor-pointer md:px-3 md:text-sm"
      @click="emit('toggle')"
    >
      <Icon
        icon="lucide:ellipsis-vertical"
        class="h-3.5 w-3.5 text-gray-400"
      />
      <p>Bulk actions</p>
    </button>

    <!-- Popup -->
    <div
      v-show="isOpen"
      class="absolute left-0 z-30 mt-2 w-56 origin-top-left rounded-xl border border-gray-200 bg-white p-1.5 shadow-xl"
    >
      <button
        v-if="deletable"
        type="button"
        class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-xs font-medium text-red-600 transition hover:bg-red-50 cursor-pointer md:text-sm"
        @click="handleBulkDelete"
      >
        <Icon icon="lucide:trash-2" class="h-4 w-4" />
        <p>Delete selected</p>
      </button>

      <button
        v-if="canHardDelete"
        type="button"
        class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-xs font-semibold text-red-700 transition hover:bg-red-100 cursor-pointer md:text-sm"
        @click="handleBulkHardDelete"
      >
        <Icon icon="lucide:shield-x" class="h-4 w-4" />
        <p>Hard delete selected</p>
      </button>

      <button
        v-if="hasBulkResetPassword"
        type="button"
        class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-xs font-medium text-amber-600 transition hover:bg-amber-50 cursor-pointer md:text-sm"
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
