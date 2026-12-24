<template>
  <!-- Chart -->
  <div ref="chartContainer" class="w-full" />
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from "vue";
import ApexCharts from "apexcharts";

// Props
const props = defineProps({
  type: {
    type: String,
    default: "line",
  },
  series: {
    type: Array,
    required: true,
  },
  options: {
    type: Object,
    default: () => ({}),
  },
  height: {
    type: [Number, String],
    default: 320,
  },
});

// State
const chartContainer = ref(null);
let chartInstance = null;

// Options builder
function buildConfig() {
  const baseChart = props.options?.chart ?? {};

  return {
    ...props.options,
    chart: {
      ...baseChart,
      type: baseChart.type ?? props.type,
      height: baseChart.height ?? props.height,
    },
    series: props.series,
  };
}

// Lifecycle
onMounted(() => {
  if (!chartContainer.value) return;

  chartInstance = new ApexCharts(chartContainer.value, buildConfig());
  chartInstance.render();
});

onBeforeUnmount(() => {
  if (chartInstance) {
    chartInstance.destroy();
    chartInstance = null;
  }
});

// Watchers
watch(
  () => [props.options, props.series, props.type, props.height],
  () => {
    if (!chartInstance) return;

    const config = buildConfig();
    chartInstance.updateOptions(config, true, true);
  },
  { deep: true },
);
</script>
