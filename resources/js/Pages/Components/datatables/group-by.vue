<template>
  <!-- Group by -->
  <div
    class="flex items-center rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs text-gray-600 shadow-xs md:px-3 md:text-sm"
  >
    <span class="font-medium text-gray-500">Group by</span>
    <div class="relative flex items-center">
      <select
        :value="modelValue"
        class="cursor-pointer appearance-none border-0 bg-transparent px-3 py-1 pl-1.5 pr-5 text-xs font-medium text-gray-700 focus:outline-none focus:ring-0 md:text-sm"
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
        class="pointer-events-none absolute right-0 h-3.5 w-3.5 text-gray-400"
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
