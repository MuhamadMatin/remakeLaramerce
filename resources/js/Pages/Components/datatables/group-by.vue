<template>
  <!-- Group by -->
  <div
    class="flex items-center rounded-lg border border-strong bg-surface px-3.5 py-2 text-sm text-ink-secondary shadow-xs"
  >
    <span class="font-medium text-ink-muted">Group by</span>
    <div class="relative flex items-center">
      <select
        :value="modelValue"
        class="cursor-pointer appearance-none border-0 bg-transparent py-0 pl-1.5 pr-6 text-sm font-medium text-ink-label focus:outline-none focus:ring-0"
        @change="handleChange"
      >
        <option value="">-</option>
        <option
          v-for="columnItem in groupableColumns"
          :key="columnItem.key || columnItem.value"
          :value="columnItem.key || columnItem.value"
        >
          {{ columnItem.label }}
        </option>
      </select>
      <Icon
        icon="lucide:chevron-down"
        class="pointer-events-none absolute right-0 h-4 w-4 text-ink-subtle"
      />
    </div>
  </div>
</template>

<script setup>
import { computed } from "vue";
import { Icon } from "@iconify/vue";

// Props
const props = defineProps({
  modelValue: {
    type: String,
    default: "",
  },
  columns: {
    type: Array,
    default: () => [],
  },
  options: {
    type: Array,
    default: () => [],
  },
});

// Emits
const emit = defineEmits({
  "update:modelValue": null,
  change: null,
});

// Columns
const groupableColumns = computed(() => {
  if (props.options && props.options.length > 0) {
    return props.options;
  }
  return props.columns.filter((columnItem) => columnItem.type !== "image");
});

// Change
function handleChange(changeEvent) {
  const nextValue = changeEvent.target.value;
  emit("update:modelValue", nextValue);
  emit("change", nextValue);
}
</script>
