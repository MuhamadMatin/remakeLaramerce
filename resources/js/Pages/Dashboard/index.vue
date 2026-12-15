<template>
  <!-- Layout -->
  <DashboardLayout class="flex min-h-screen flex-col bg-slate-50 font-sans text-gray-900">
    <!-- Content -->
    <div class="relative flex flex-1">
      <!-- Main -->
      <main class="flex w-full min-w-0 flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-gray-500 md:text-sm" aria-label="Breadcrumb">
          <span class="text-gray-500">Dashboard</span>
          <Icon icon="lucide:chevron-right" class="h-3.5 w-3.5 text-gray-400" />
          <span class="font-medium text-gray-800">Monthly Report</span>
        </nav>

        <!-- Header -->
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
          <div class="flex flex-col gap-1.5">
            <div class="flex flex-wrap items-center gap-2.5">
              <h1 class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl">
                Monthly Report
              </h1>
              <span class="inline-flex items-center gap-1.5 rounded-full border border-gray-200 bg-white px-2.5 py-0.5 text-xs font-medium text-gray-700">
                <Icon icon="lucide:store" class="h-3.5 w-3.5 text-gray-500" />
                <span>{{ scopeLabel }}</span>
              </span>
            </div>
            <p class="text-xs text-gray-500 md:text-sm">
              Sales performance for {{ selectedYear }} · Updated {{ generatedAt }}
            </p>
          </div>

          <!-- Filters -->
          <div class="flex flex-wrap items-center gap-2.5">
            <div class="relative flex-1 md:flex-none">
              <label class="sr-only">Report year</label>
              <select
                v-model.number="yearModel"
                :disabled="isLoading"
                aria-label="Select report year"
                class="block w-full cursor-pointer appearance-none rounded-lg border border-gray-200 bg-white py-2 pr-9 pl-3.5 text-sm font-medium text-gray-900 shadow-xs transition-colors hover:border-gray-300 focus:border-gray-900 focus:ring-1 focus:ring-gray-900 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 md:w-32"
                @change="handleYearChange"
              >
                <option v-for="yearOption in availableYears" :key="yearOption" :value="yearOption">
                  {{ yearOption }}
                </option>
              </select>
              <Icon
                icon="lucide:chevron-down"
                class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-gray-400"
              />
            </div>

            <button
              type="button"
              :disabled="isLoading"
              class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg bg-gray-900 px-4 py-2 text-sm font-medium text-white shadow-xs transition-colors hover:bg-gray-700 active:bg-black disabled:cursor-not-allowed disabled:opacity-60"
              @click="handleRefresh"
            >
              <Icon
                icon="lucide:refresh-cw"
                class="h-4 w-4"
                :class="isLoading ? 'animate-spin' : ''"
              />
              <span>Refresh</span>
            </button>
          </div>
        </div>

        <!-- Notice -->
        <div
          v-if="!hasAssignedStore"
          class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800"
        >
          <Icon icon="lucide:alert-circle" class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
          <div>
            <p class="font-semibold">No store assigned</p>
            <p class="mt-0.5 text-xs text-amber-700 md:text-sm">
              Your account is not linked to any store yet, so monthly sales figures are currently empty.
            </p>
          </div>
        </div>

        <!-- KPI -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4 lg:gap-5">
          <!-- Revenue -->
          <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-medium tracking-wide text-gray-500 uppercase">Total Revenue</p>
              <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-700">
                <Icon icon="lucide:dollar-sign" class="h-4 w-4" />
              </div>
            </div>
            <h2 class="mt-3 text-2xl font-bold tracking-tight text-gray-950 tabular-nums md:text-3xl">
              {{ formatCurrency(summary.revenue) }}
            </h2>
            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
              <span
                v-if="summary.latestMonthGrowth !== null"
                class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-semibold"
                :class="
                  summary.latestMonthGrowth >= 0
                    ? 'bg-emerald-50 text-emerald-700'
                    : 'bg-rose-50 text-rose-700'
                "
              >
                <Icon
                  :icon="summary.latestMonthGrowth >= 0 ? 'lucide:trending-up' : 'lucide:trending-down'"
                  class="h-3.5 w-3.5"
                />
                <span>{{ summary.latestMonthGrowth >= 0 ? '+' : '' }}{{ summary.latestMonthGrowth }}%</span>
              </span>
              <span class="text-gray-500">
                {{
                  summary.latestMonthGrowth !== null
                    ? `${summary.latestMonthLabel} vs ${summary.previousMonthLabel}`
                    : 'Excludes canceled orders'
                }}
              </span>
            </div>
          </div>

          <!-- Orders -->
          <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-medium tracking-wide text-gray-500 uppercase">Total Orders</p>
              <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-700">
                <Icon icon="lucide:shopping-bag" class="h-4 w-4" />
              </div>
            </div>
            <h2 class="mt-3 text-2xl font-bold tracking-tight text-gray-950 tabular-nums md:text-3xl">
              {{ formatNumber(summary.totalOrders) }}
            </h2>
            <p class="mt-3 text-xs text-gray-500">
              {{ formatNumber(summary.deliveredOrders) }} delivered · {{ formatNumber(summary.canceledOrders) }} canceled
            </p>
          </div>

          <!-- Items -->
          <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-medium tracking-wide text-gray-500 uppercase">Items Sold</p>
              <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-700">
                <Icon icon="lucide:package" class="h-4 w-4" />
              </div>
            </div>
            <h2 class="mt-3 text-2xl font-bold tracking-tight text-gray-950 tabular-nums md:text-3xl">
              {{ formatNumber(summary.itemsSold) }}
            </h2>
            <p class="mt-3 text-xs text-gray-500">
              Avg {{ summary.averageItemsPerOrder }} items / valid order
            </p>
          </div>

          <!-- AOV -->
          <div class="flex flex-col justify-between rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between gap-2">
              <p class="text-xs font-medium tracking-wide text-gray-500 uppercase">Avg Order Value</p>
              <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-100 text-gray-700">
                <Icon icon="lucide:bar-chart-3" class="h-4 w-4" />
              </div>
            </div>
            <h2 class="mt-3 text-2xl font-bold tracking-tight text-gray-950 tabular-nums md:text-3xl">
              {{ formatCurrency(summary.averageOrderValue) }}
            </h2>
            <p class="mt-3 text-xs text-gray-500">
              {{
                summary.peakMonthLabel
                  ? `Peak: ${summary.peakMonthLabel} (${formatCompactCurrency(summary.peakMonthRevenue)})`
                  : 'No valid orders yet'
              }}
            </p>
          </div>
        </div>

        <!-- Combo Chart -->
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-xs md:p-6">
          <div class="mb-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <div>
              <h2 class="text-base font-semibold text-gray-950 md:text-lg">
                Monthly Revenue & Orders ({{ selectedYear }})
              </h2>
              <p class="text-xs text-gray-500 md:text-sm">
                Non-canceled revenue (bars) compared with total order volume (line) from January to December.
              </p>
            </div>
            <div class="flex items-center gap-4 text-xs font-medium text-gray-600">
              <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-xs bg-gray-900"></span>
                <span>Revenue</span>
              </span>
              <span class="inline-flex items-center gap-1.5">
                <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                <span>Orders</span>
              </span>
            </div>
          </div>

          <div v-if="hasOrders" class="min-h-80">
            <ApexChart
              type="line"
              :height="340"
              :series="revenueOrdersSeries"
              :options="revenueOrdersOptions"
            />
          </div>
          <div v-else class="flex h-64 flex-col items-center justify-center gap-2 rounded-lg bg-gray-50 text-gray-500">
            <Icon icon="lucide:line-chart" class="h-8 w-8 text-gray-300" />
            <p class="text-sm font-medium">No transactions recorded for {{ selectedYear }}</p>
          </div>
        </section>

        <!-- Breakdown Charts -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
          <!-- Status Donut -->
          <section class="flex flex-col rounded-xl border border-gray-200 bg-white p-5 shadow-xs md:p-6">
            <div class="mb-4">
              <h2 class="text-base font-semibold text-gray-950 md:text-lg">
                Order Status Distribution
              </h2>
              <p class="text-xs text-gray-500 md:text-sm">
                Share of all orders across fulfillment stages in {{ selectedYear }}.
              </p>
            </div>

            <div v-if="hasOrders" class="flex flex-1 flex-col gap-5 md:flex-row md:items-center">
              <div class="w-full md:w-1/2">
                <ApexChart
                  type="donut"
                  :height="260"
                  :series="statusSeries"
                  :options="statusOptions"
                />
              </div>

              <!-- Legend -->
              <ul class="flex w-full flex-col gap-2.5 md:w-1/2">
                <li
                  v-for="item in statusBreakdown"
                  :key="item.key"
                  class="flex items-center justify-between gap-3 rounded-lg border border-gray-100 bg-gray-50 px-3 py-2 text-xs md:text-sm"
                >
                  <div class="flex items-center gap-2 min-w-0">
                    <span
                      class="h-2.5 w-2.5 shrink-0 rounded-full"
                      :style="{ backgroundColor: item.color }"
                    ></span>
                    <span class="truncate font-medium text-gray-800">{{ item.label }}</span>
                  </div>
                  <div class="flex items-center gap-2 shrink-0 tabular-nums">
                    <span class="font-semibold text-gray-950">{{ formatNumber(item.count) }}</span>
                    <span class="w-11 text-right text-xs text-gray-500">{{ item.percentage }}%</span>
                  </div>
                </li>
              </ul>
            </div>
            <div v-else class="flex h-60 flex-col items-center justify-center gap-2 rounded-lg bg-gray-50 text-gray-500">
              <Icon icon="lucide:pie-chart" class="h-8 w-8 text-gray-300" />
              <p class="text-sm font-medium">No status data for {{ selectedYear }}</p>
            </div>
          </section>

          <!-- Payment Bar -->
          <section class="flex flex-col rounded-xl border border-gray-200 bg-white p-5 shadow-xs md:p-6">
            <div class="mb-4">
              <h2 class="text-base font-semibold text-gray-950 md:text-lg">
                Payment Methods
              </h2>
              <p class="text-xs text-gray-500 md:text-sm">
                Order volume and non-canceled revenue by payment method in {{ selectedYear }}.
              </p>
            </div>

            <div v-if="hasOrders" class="flex flex-1 flex-col justify-between gap-4">
              <ApexChart
                type="bar"
                :height="240"
                :series="paymentSeries"
                :options="paymentOptions"
              />

              <!-- Summary -->
              <div class="grid grid-cols-1 gap-2 md:grid-cols-3">
                <div
                  v-for="item in paymentBreakdown"
                  :key="item.key"
                  class="rounded-lg border border-gray-100 bg-gray-50 px-3 py-2"
                >
                  <p class="text-xs font-medium text-gray-500">{{ item.label }}</p>
                  <p class="mt-0.5 text-sm font-semibold text-gray-950 tabular-nums">
                    {{ formatNumber(item.count) }} <span class="text-xs font-normal text-gray-500">({{ item.percentage }}%)</span>
                  </p>
                  <p class="text-xs text-gray-500 tabular-nums">
                    {{ formatCompactCurrency(item.revenue) }}
                  </p>
                </div>
              </div>
            </div>
            <div v-else class="flex h-60 flex-col items-center justify-center gap-2 rounded-lg bg-gray-50 text-gray-500">
              <Icon icon="lucide:credit-card" class="h-8 w-8 text-gray-300" />
              <p class="text-sm font-medium">No payment data for {{ selectedYear }}</p>
            </div>
          </section>
        </div>

        <!-- Monthly Table -->
        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-xs">
          <div class="flex flex-col gap-1 border-b border-gray-200 px-5 py-4 md:flex-row md:items-center md:justify-between md:px-6">
            <div>
              <h2 class="text-base font-semibold text-gray-950 md:text-lg">
                Monthly Summary ({{ selectedYear }})
              </h2>
              <p class="text-xs text-gray-500">
                Detailed breakdown for all 12 months. Revenue and AOV exclude canceled orders.
              </p>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full min-w-160 border-collapse text-left text-xs md:text-sm">
              <thead>
                <tr class="border-b border-gray-200 bg-gray-50 text-xs font-semibold tracking-wider text-gray-500 uppercase">
                  <th class="px-5 py-3">Month</th>
                  <th class="px-4 py-3 text-right">Orders</th>
                  <th class="px-4 py-3 text-right">Items Sold</th>
                  <th class="px-4 py-3 text-right">Revenue</th>
                  <th class="px-4 py-3 text-right">Avg Order Value</th>
                  <th class="px-4 py-3 text-right">Delivered</th>
                  <th class="px-5 py-3 text-right">Canceled</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <tr
                  v-for="row in monthlyReport"
                  :key="row.month"
                  class="transition-colors hover:bg-gray-50"
                >
                  <td class="px-5 py-3 font-medium text-gray-900">
                    {{ row.label }} {{ selectedYear }}
                  </td>
                  <td class="px-4 py-3 text-right text-gray-700 tabular-nums">
                    {{ formatNumber(row.orders) }}
                  </td>
                  <td class="px-4 py-3 text-right text-gray-700 tabular-nums">
                    {{ formatNumber(row.itemsSold) }}
                  </td>
                  <td class="px-4 py-3 text-right font-semibold text-gray-950 tabular-nums">
                    {{ formatCurrency(row.revenue) }}
                  </td>
                  <td class="px-4 py-3 text-right text-gray-700 tabular-nums">
                    {{ formatCurrency(row.averageOrderValue) }}
                  </td>
                  <td class="px-4 py-3 text-right text-emerald-700 tabular-nums">
                    {{ formatNumber(row.deliveredOrders) }}
                  </td>
                  <td class="px-5 py-3 text-right text-rose-600 tabular-nums">
                    {{ formatNumber(row.canceledOrders) }}
                  </td>
                </tr>
              </tbody>
              <tfoot>
                <tr class="border-t-2 border-gray-200 bg-gray-50 font-semibold text-gray-950">
                  <td class="px-5 py-3.5">Total ({{ selectedYear }})</td>
                  <td class="px-4 py-3.5 text-right tabular-nums">
                    {{ formatNumber(summary.totalOrders) }}
                  </td>
                  <td class="px-4 py-3.5 text-right tabular-nums">
                    {{ formatNumber(summary.itemsSold) }}
                  </td>
                  <td class="px-4 py-3.5 text-right tabular-nums">
                    {{ formatCurrency(summary.revenue) }}
                  </td>
                  <td class="px-4 py-3.5 text-right tabular-nums">
                    {{ formatCurrency(summary.averageOrderValue) }}
                  </td>
                  <td class="px-4 py-3.5 text-right text-emerald-700 tabular-nums">
                    {{ formatNumber(summary.deliveredOrders) }}
                  </td>
                  <td class="px-5 py-3.5 text-right text-rose-600 tabular-nums">
                    {{ formatNumber(summary.canceledOrders) }}
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>
        </section>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { ref, computed, watch } from "vue";
import { router } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../Layouts/Dashboard/dashboard.vue";
import ApexChart from "../Components/ApexChart.vue";
import { formatCurrency } from "../../formatCurrency.js";

// Props
const props = defineProps({
  selectedYear: {
    type: Number,
    default: () => new Date().getFullYear(),
  },
  availableYears: {
    type: Array,
    default: () => [new Date().getFullYear()],
  },
  scopeLabel: {
    type: String,
    default: "All Stores",
  },
  hasAssignedStore: {
    type: Boolean,
    default: true,
  },
  summary: {
    type: Object,
    default: () => ({
      revenue: 0,
      totalOrders: 0,
      validOrders: 0,
      itemsSold: 0,
      averageOrderValue: 0,
      averageItemsPerOrder: 0,
      deliveredOrders: 0,
      canceledOrders: 0,
      peakMonthLabel: null,
      peakMonthRevenue: 0,
      latestMonthGrowth: null,
      latestMonthLabel: null,
      previousMonthLabel: null,
    }),
  },
  monthlyReport: {
    type: Array,
    default: () => [],
  },
  statusBreakdown: {
    type: Array,
    default: () => [],
  },
  paymentBreakdown: {
    type: Array,
    default: () => [],
  },
  generatedAt: {
    type: String,
    default: "",
  },
});

// State
const yearModel = ref(props.selectedYear);
const isLoading = ref(false);

watch(
  () => props.selectedYear,
  (nextYear) => {
    yearModel.value = nextYear;
  }
);

// Helpers
const formatNumber = (value) => {
  return Number(value || 0).toLocaleString("en-US");
};

const formatCompactCurrency = (value) => {
  const num = Number(value || 0);
  if (Math.abs(num) >= 1_000_000_000) {
    return `$${(num / 1_000_000_000).toFixed(2)}B`;
  }
  if (Math.abs(num) >= 1_000_000) {
    return `$${(num / 1_000_000).toFixed(2)}M`;
  }
  if (Math.abs(num) >= 1_000) {
    return `$${(num / 1_000).toFixed(1)}K`;
  }
  return formatCurrency(num);
};

const formatCompactNumber = (value) => {
  const num = Number(value || 0);
  if (Math.abs(num) >= 1_000_000) {
    return `${(num / 1_000_000).toFixed(1)}M`;
  }
  if (Math.abs(num) >= 1_000) {
    return `${(num / 1_000).toFixed(1)}K`;
  }
  return Math.round(num).toLocaleString("en-US");
};

// Actions
const fetchReport = (params) => {
  isLoading.value = true;
  router.get("/dashboard", params, {
    preserveState: true,
    preserveScroll: true,
    onFinish: () => {
      isLoading.value = false;
    },
  });
};

const handleYearChange = () => {
  fetchReport({ year: yearModel.value });
};

const handleRefresh = () => {
  fetchReport({ year: yearModel.value, refresh: 1 });
};

// Computed
const hasOrders = computed(() => Number(props.summary?.totalOrders || 0) > 0);

const monthLabels = computed(() =>
  props.monthlyReport.map((item) => item.shortLabel)
);

// Combo chart
const revenueOrdersSeries = computed(() => [
  {
    name: "Revenue",
    type: "column",
    data: props.monthlyReport.map((item) => Number(item.revenue || 0)),
  },
  {
    name: "Orders",
    type: "line",
    data: props.monthlyReport.map((item) => Number(item.orders || 0)),
  },
]);

const revenueOrdersOptions = computed(() => ({
  chart: {
    type: "line",
    fontFamily: "Instrument Sans, ui-sans-serif, system-ui, sans-serif",
    toolbar: { show: false },
    zoom: { enabled: false },
  },
  colors: ["#111827", "#059669"],
  stroke: {
    width: [0, 3],
    curve: "smooth",
  },
  plotOptions: {
    bar: {
      columnWidth: "52%",
      borderRadius: 5,
      borderRadiusApplication: "end",
    },
  },
  markers: {
    size: [0, 4],
    strokeWidth: 2,
    strokeColors: "#ffffff",
    hover: { sizeOffset: 2 },
  },
  dataLabels: { enabled: false },
  legend: { show: false },
  grid: {
    borderColor: "#f3f4f6",
    strokeDashArray: 4,
    padding: { left: 8, right: 8 },
  },
  xaxis: {
    categories: monthLabels.value,
    axisBorder: { show: false },
    axisTicks: { show: false },
    labels: {
      style: { colors: "#6b7280", fontSize: "12px" },
    },
  },
  yaxis: [
    {
      seriesName: "Revenue",
      labels: {
        style: { colors: "#6b7280", fontSize: "12px" },
        formatter: (val) => formatCompactCurrency(val),
      },
    },
    {
      opposite: true,
      seriesName: "Orders",
      labels: {
        style: { colors: "#059669", fontSize: "12px" },
        formatter: (val) => formatCompactNumber(val),
      },
    },
  ],
  tooltip: {
    shared: true,
    intersect: false,
    y: {
      formatter: (val, { seriesIndex }) => {
        if (seriesIndex === 0) {
          return formatCurrency(val);
        }
        return `${formatNumber(val)} orders`;
      },
    },
  },
}));

// Status donut
const statusSeries = computed(() =>
  props.statusBreakdown.map((item) => Number(item.count || 0))
);

const statusOptions = computed(() => ({
  chart: {
    type: "donut",
    fontFamily: "Instrument Sans, ui-sans-serif, system-ui, sans-serif",
  },
  labels: props.statusBreakdown.map((item) => item.label),
  colors: props.statusBreakdown.map((item) => item.color),
  legend: { show: false },
  stroke: {
    width: 2,
    colors: ["#ffffff"],
  },
  dataLabels: {
    enabled: false,
  },
  plotOptions: {
    pie: {
      donut: {
        size: "68%",
        labels: {
          show: true,
          name: {
            show: true,
            fontSize: "12px",
            color: "#6b7280",
          },
          value: {
            show: true,
            fontSize: "18px",
            fontWeight: 700,
            color: "#030712",
            formatter: (val) => formatNumber(val),
          },
          total: {
            show: true,
            label: "Total Orders",
            fontSize: "12px",
            color: "#6b7280",
            formatter: () => formatNumber(props.summary?.totalOrders || 0),
          },
        },
      },
    },
  },
  tooltip: {
    y: {
      formatter: (val) => `${formatNumber(val)} orders`,
    },
  },
}));

// Payment bar
const paymentSeries = computed(() => [
  {
    name: "Orders",
    data: props.paymentBreakdown.map((item) => Number(item.count || 0)),
  },
]);

const paymentOptions = computed(() => ({
  chart: {
    type: "bar",
    fontFamily: "Instrument Sans, ui-sans-serif, system-ui, sans-serif",
    toolbar: { show: false },
  },
  colors: props.paymentBreakdown.map((item) => item.color),
  plotOptions: {
    bar: {
      horizontal: true,
      distributed: true,
      barHeight: "55%",
      borderRadius: 6,
      borderRadiusApplication: "end",
    },
  },
  legend: { show: false },
  dataLabels: {
    enabled: true,
    textAnchor: "start",
    offsetX: 6,
    style: {
      fontSize: "12px",
      fontWeight: 600,
      colors: ["#111827"],
    },
    formatter: (val) => formatCompactNumber(val),
  },
  grid: {
    borderColor: "#f3f4f6",
    strokeDashArray: 4,
    xaxis: { lines: { show: true } },
    yaxis: { lines: { show: false } },
  },
  xaxis: {
    categories: props.paymentBreakdown.map((item) => item.label),
    axisBorder: { show: false },
    axisTicks: { show: false },
    labels: {
      style: { colors: "#6b7280", fontSize: "12px" },
      formatter: (val) => formatCompactNumber(val),
    },
  },
  yaxis: {
    labels: {
      style: { colors: "#374151", fontSize: "12px", fontWeight: 500 },
    },
  },
  tooltip: {
    y: {
      formatter: (val, { dataPointIndex }) => {
        const entry = props.paymentBreakdown[dataPointIndex];
        const revenueText = entry ? ` · ${formatCurrency(entry.revenue)}` : "";
        return `${formatNumber(val)} orders${revenueText}`;
      },
    },
  },
}));
</script>
