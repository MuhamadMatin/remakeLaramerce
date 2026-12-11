<template>
  <!-- Search -->
  <div class="relative flex-1 min-w-0 md:w-56 md:flex-initial lg:w-64">
    <Icon
      icon="lucide:search"
      class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
    />
    <input
      :value="localValue"
      type="text"
      :placeholder="placeholder"
      class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 pl-9 pr-3 text-xs text-gray-800 placeholder-gray-400 shadow-xs transition focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-700 md:text-sm"
      @input="handleInput"
    />
  </div>
</template>

<script setup>
import { ref, watch } from "vue";
import { Icon } from "@iconify/vue";
import debounce from "../../../debounce.js";

// Props
const props = defineProps({
  modelValue: {
    type: String,
    default: "",
  },
  placeholder: {
    type: String,
    default: "Search",
  },
  delay: {
    type: Number,
    default: 400,
  },
});

// Emits
const emit = defineEmits({
  "update:modelValue": null,
  search: null,
});

// State
const localValue = ref(props.modelValue);

// Sync
watch(
  () => props.modelValue,
  (nextValue) => {
    const normalizedValue = typeof nextValue === "string" ? nextValue : "";
    if (normalizedValue !== localValue.value) {
      localValue.value = normalizedValue;
    }
  },
);

// Debounce
const emitDebouncedSearch = debounce((searchText) => {
  emit("search", searchText);
}, props.delay);

// Input
function handleInput(inputEvent) {
  const nextValue = inputEvent.target.value;
  localValue.value = nextValue;
  emit("update:modelValue", nextValue);
  emitDebouncedSearch(nextValue);
}
</script>
