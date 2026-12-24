<template>
  <!-- Layout -->
  <DashboardLayout
    class="flex min-h-screen flex-col bg-dashboard font-sans text-ink"
  >
    <!-- Content -->
    <div class="relative flex flex-1">
      <!-- Main -->
      <main class="flex w-full min-w-0 flex-1 flex-col gap-6 p-4 md:p-6 lg:p-8">
        <!-- Breadcrumb -->
        <nav
          class="flex items-center gap-2 text-xs text-ink-muted md:text-sm"
          aria-label="Breadcrumb"
        >
          <span class="text-ink-muted">Dashboard</span>
          <Icon
            icon="lucide:chevron-right"
            class="h-3.5 w-3.5 text-ink-subtle"
          />
          <span class="font-medium text-ink-strong">Monthly Report</span>
        </nav>

        <!-- Header -->
        <div
          class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
          <div class="flex flex-col gap-1.5">
            <div class="flex flex-wrap items-center gap-2.5">
              <h1
                class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
              >
                Monthly Report
              </h1>
              <span
                class="inline-flex items-center gap-1.5 rounded-full border border-strong bg-surface px-2.5 py-0.5 text-xs font-medium text-ink-label"
              >
                <Icon icon="lucide:store" class="h-3.5 w-3.5 text-ink-muted" />
                <span>{{ scopeLabel }}</span>
              </span>
            </div>
            <p class="text-xs text-ink-muted md:text-sm">
              Sales performance for {{ currentYearModel }}
              <span v-if="generatedAt"> · Updated {{ generatedAt }}</span>
              <span v-else-if="isAnyLoading"> · Loading chart data...</span>
            </p>
          </div>

          <!-- Filters -->
          <div class="flex flex-wrap items-center justify-end gap-2.5">
            <div class="relative">
              <label class="sr-only">Report year</label>
              <select
                v-model.number="currentYearModel"
                aria-label="Select report year"
                class="block w-32 cursor-pointer appearance-none rounded-lg border border-input bg-input py-2 pr-9 pl-3.5 text-sm font-medium text-ink shadow-xs transition-colors hover:border-strong focus:border-focus focus:ring-1 focus:ring-focus focus:outline-none"
                @change="handleYearChange"
              >
                <option
                  v-for="yearOption in availableYearsList"
                  :key="yearOption"
                  :value="yearOption"
                >
                  {{ yearOption }}
                </option>
              </select>
              <Icon
                icon="lucide:chevron-down"
                class="pointer-events-none absolute top-1/2 right-3 h-4 w-4 -translate-y-1/2 text-ink-subtle"
              />
            </div>

            <button
              type="button"
              :disabled="isAnyLoading"
              class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-ink shadow-xs transition-colors hover:bg-primary-hover active:bg-primary-active disabled:cursor-not-allowed disabled:opacity-60"
              @click="handleRefresh"
            >
              <Icon
                icon="lucide:refresh-cw"
                class="h-4 w-4"
                :class="isAnyLoading ? 'animate-spin' : ''"
              />
              <span>Refresh</span>
            </button>
          </div>
        </div>

        <!-- Store notice -->
        <div
          v-if="!hasAssignedStore"
          class="flex items-start gap-3 rounded-xl border border-warning-border bg-warning-surface p-4 text-sm text-warning"
        >
          <Icon
            icon="lucide:alert-circle"
            class="mt-0.5 h-5 w-5 shrink-0 text-warning"
          />
          <div>
            <p class="font-semibold">No store assigned</p>
            <p class="mt-0.5 text-xs text-warning opacity-90 md:text-sm">
              Your account is not linked to any store yet, so monthly sales
              figures are currently empty.
            </p>
          </div>
        </div>

        <!-- Error notice -->
        <div
          v-if="errorMessage"
          class="flex items-center justify-between gap-3 rounded-xl border border-cancelled-border bg-cancelled-surface p-4 text-sm text-cancelled"
        >
          <div class="flex items-start gap-2.5">
            <Icon
              icon="lucide:alert-triangle"
              class="mt-0.5 h-4 w-4 shrink-0 text-cancelled"
            />
            <span>{{ errorMessage }}</span>
          </div>
          <button
            type="button"
            class="shrink-0 cursor-pointer rounded-lg border border-cancelled-border bg-surface px-4 py-2 text-sm font-medium text-cancelled hover:bg-hover"
            @click="loadDashboardCharts(false)"
          >
            Retry
          </button>
        </div>

        <!-- KPI -->
        <div
          class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4 lg:gap-5"
        >
          <!-- Revenue -->
          <div
            class="flex flex-col justify-between rounded-xl border border-strong bg-surface p-5 shadow-xs"
          >
            <div class="flex items-center justify-between gap-2">
              <p
                class="text-xs font-medium tracking-wide text-ink-muted uppercase"
              >
                Total Revenue
              </p>
              <div
                class="flex h-9 w-9 items-center justify-center rounded-lg bg-elevated text-ink-label"
              >
                <Icon icon="lucide:dollar-sign" class="h-4 w-4" />
              </div>
            </div>
            <div v-if="loadingRevenue" class="mt-3 space-y-2.5">
              <div class="h-8 w-36 animate-pulse rounded bg-skeleton"></div>
              <div class="h-4 w-28 animate-pulse rounded bg-skeleton"></div>
            </div>
            <template v-else>
              <h2
                class="mt-3 text-2xl font-bold tracking-tight text-heading tabular-nums md:text-3xl"
              >
                {{ formatCurrency(revenueData.totalRevenue) }}
              </h2>
              <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                <span
                  v-if="revenueData.latestMonthGrowth !== null"
                  class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-semibold"
                  :class="
                    revenueData.latestMonthGrowth >= 0
                      ? 'bg-success-surface text-success'
                      : 'bg-cancelled-surface text-cancelled'
                  "
                >
                  <Icon
                    :icon="
                      revenueData.latestMonthGrowth >= 0
                        ? 'lucide:trending-up'
                        : 'lucide:trending-down'
                    "
                    class="h-3.5 w-3.5"
                  />
                  <span
                    >{{ revenueData.latestMonthGrowth >= 0 ? "+" : ""
                    }}{{ revenueData.latestMonthGrowth }}%</span
                  >
                </span>
                <span class="text-ink-muted">
                  {{
                    revenueData.latestMonthGrowth !== null
                      ? `${revenueData.latestMonthLabel} vs ${revenueData.previousMonthLabel}`
                      : "Excludes canceled orders"
                  }}
                </span>
              </div>
            </template>
          </div>

          <!-- Orders -->
          <div
            class="flex flex-col justify-between rounded-xl border border-strong bg-surface p-5 shadow-xs"
          >
            <div class="flex items-center justify-between gap-2">
              <p
                class="text-xs font-medium tracking-wide text-ink-muted uppercase"
              >
                Total Orders
              </p>
              <div
                class="flex h-9 w-9 items-center justify-center rounded-lg bg-elevated text-ink-label"
              >
                <Icon icon="lucide:shopping-bag" class="h-4 w-4" />
              </div>
            </div>
            <div v-if="loadingOrders" class="mt-3 space-y-2.5">
              <div class="h-8 w-28 animate-pulse rounded bg-skeleton"></div>
              <div class="h-4 w-36 animate-pulse rounded bg-skeleton"></div>
            </div>
            <template v-else>
              <h2
                class="mt-3 text-2xl font-bold tracking-tight text-heading tabular-nums md:text-3xl"
              >
                {{ formatNumber(orderData.totalOrders) }}
              </h2>
              <p class="mt-3 text-xs text-ink-muted">
                {{ formatNumber(orderData.deliveredOrders) }} delivered ·
                {{ formatNumber(orderData.canceledOrders) }} canceled
              </p>
            </template>
          </div>

          <!-- Items -->
          <div
            class="flex flex-col justify-between rounded-xl border border-strong bg-surface p-5 shadow-xs"
          >
            <div class="flex items-center justify-between gap-2">
              <p
                class="text-xs font-medium tracking-wide text-ink-muted uppercase"
              >
                Items Sold
              </p>
              <div
                class="flex h-9 w-9 items-center justify-center rounded-lg bg-elevated text-ink-label"
              >
                <Icon icon="lucide:package" class="h-4 w-4" />
              </div>
            </div>
            <div v-if="loadingItemsSold" class="mt-3 space-y-2.5">
              <div class="h-8 w-28 animate-pulse rounded bg-skeleton"></div>
              <div class="h-4 w-32 animate-pulse rounded bg-skeleton"></div>
            </div>
            <template v-else>
              <h2
                class="mt-3 text-2xl font-bold tracking-tight text-heading tabular-nums md:text-3xl"
              >
                {{ formatNumber(itemSoldData.totalItemsSold) }}
              </h2>
              <p class="mt-3 text-xs text-ink-muted">
                Avg {{ averageItemsPerOrder }} items / valid order
              </p>
            </template>
          </div>

          <!-- AOV -->
          <div
            class="flex flex-col justify-between rounded-xl border border-strong bg-surface p-5 shadow-xs"
          >
            <div class="flex items-center justify-between gap-2">
              <p
                class="text-xs font-medium tracking-wide text-ink-muted uppercase"
              >
                Avg Order Value
              </p>
              <div
                class="flex h-9 w-9 items-center justify-center rounded-lg bg-elevated text-ink-label"
              >
                <Icon icon="lucide:bar-chart-3" class="h-4 w-4" />
              </div>
            </div>
            <div v-if="loadingRevenue" class="mt-3 space-y-2.5">
              <div class="h-8 w-32 animate-pulse rounded bg-skeleton"></div>
              <div class="h-4 w-36 animate-pulse rounded bg-skeleton"></div>
            </div>
            <template v-else>
              <h2
                class="mt-3 text-2xl font-bold tracking-tight text-heading tabular-nums md:text-3xl"
              >
                {{ formatCurrency(averageOrderValue) }}
              </h2>
              <p class="mt-3 text-xs text-ink-muted">
                {{
                  revenueData.peakMonthLabel
                    ? `Peak: ${revenueData.peakMonthLabel} (${formatCompactCurrency(revenueData.peakMonthRevenue)})`
                    : "No valid orders yet"
                }}
              </p>
            </template>
          </div>
        </div>

        <!-- Combo chart -->
        <section
          class="rounded-xl border border-strong bg-surface p-5 shadow-xs md:p-6"
        >
          <div
            class="mb-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between"
          >
            <div>
              <h2 class="text-base font-semibold text-heading md:text-lg">
                Monthly Revenue & Orders ({{ currentYearModel }})
              </h2>
              <p class="text-xs text-ink-muted md:text-sm">
                Non-canceled revenue (bars) compared with total order volume
                (line) from January to December.
              </p>
            </div>
            <div
              class="flex items-center gap-4 text-xs font-medium text-ink-secondary"
            >
              <span class="inline-flex items-center gap-1.5">
                <span
                  class="h-2.5 w-2.5 rounded-xs"
                  :style="{ backgroundColor: chartPalette.primary }"
                ></span>
                <span>Revenue</span>
              </span>
              <span class="inline-flex items-center gap-1.5">
                <span
                  class="h-2.5 w-2.5 rounded-full"
                  :style="{ backgroundColor: chartPalette.success }"
                ></span>
                <span>Orders</span>
              </span>
            </div>
          </div>

          <div
            v-if="loadingRevenue || loadingOrders"
            class="flex h-80 flex-col justify-end gap-3 rounded-lg bg-elevated p-5"
          >
            <div class="flex h-56 items-end justify-between gap-2 md:gap-4">
              <div
                v-for="barIndex in 12"
                :key="barIndex"
                class="flex-1 animate-pulse rounded-t bg-skeleton"
                :style="{ height: `${30 + ((barIndex * 19) % 65)}%` }"
              ></div>
            </div>
            <div class="h-3 w-full animate-pulse rounded bg-skeleton"></div>
          </div>
          <div v-else-if="hasRevenueOrOrders" class="min-h-80">
            <ApexChart
              type="line"
              :height="340"
              :series="revenueOrdersSeries"
              :options="revenueOrdersOptions"
            />
          </div>
          <div
            v-else
            class="flex h-64 flex-col items-center justify-center gap-2 rounded-lg bg-elevated text-ink-muted"
          >
            <Icon icon="lucide:line-chart" class="h-8 w-8 text-ink-subtle" />
            <p class="text-sm font-medium">
              No transactions recorded for {{ currentYearModel }}
            </p>
          </div>
        </section>

        <!-- Breakdown charts -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
          <!-- Status donut -->
          <section
            class="flex flex-col rounded-xl border border-strong bg-surface p-5 shadow-xs md:p-6"
          >
            <div class="mb-4">
              <h2 class="text-base font-semibold text-heading md:text-lg">
                Order Status Distribution
              </h2>
              <p class="text-xs text-ink-muted md:text-sm">
                Share of all orders across fulfillment stages in
                {{ currentYearModel }}.
              </p>
            </div>

            <div
              v-if="loadingOrders"
              class="flex flex-1 flex-col gap-5 md:flex-row md:items-center"
            >
              <div class="flex w-full items-center justify-center md:w-1/2">
                <div
                  class="h-48 w-48 animate-pulse rounded-full border-16 border-skeleton bg-surface"
                ></div>
              </div>
              <div class="flex w-full flex-col gap-2.5 md:w-1/2">
                <div
                  v-for="rowIndex in 5"
                  :key="rowIndex"
                  class="h-10 w-full animate-pulse rounded-lg bg-skeleton"
                ></div>
              </div>
            </div>
            <div
              v-else-if="orderData.totalOrders > 0"
              class="flex flex-1 flex-col gap-5 md:flex-row md:items-center"
            >
              <div class="w-full md:w-1/2">
                <ApexChart
                  type="donut"
                  :height="260"
                  :series="statusSeries"
                  :options="statusOptions"
                />
              </div>

              <ul class="flex w-full flex-col gap-2.5 md:w-1/2">
                <li
                  v-for="item in orderData.statusBreakdown"
                  :key="item.key"
                  class="flex items-center justify-between gap-3 rounded-lg border border-subtle bg-elevated px-3 py-2 text-xs md:text-sm"
                >
                  <div class="flex min-w-0 items-center gap-2">
                    <span
                      class="h-2.5 w-2.5 shrink-0 rounded-full"
                      :style="{
                        backgroundColor: getStatusChartColor(item.key),
                      }"
                    ></span>
                    <span class="truncate font-medium text-ink-strong">{{
                      item.label
                    }}</span>
                  </div>
                  <div class="flex shrink-0 items-center gap-2 tabular-nums">
                    <span class="font-semibold text-heading">{{
                      formatNumber(item.count)
                    }}</span>
                    <span class="w-11 text-right text-xs text-ink-muted"
                      >{{ item.percentage }}%</span
                    >
                  </div>
                </li>
              </ul>
            </div>
            <div
              v-else
              class="flex h-60 flex-col items-center justify-center gap-2 rounded-lg bg-elevated text-ink-muted"
            >
              <Icon icon="lucide:pie-chart" class="h-8 w-8 text-ink-subtle" />
              <p class="text-sm font-medium">
                No status data for {{ currentYearModel }}
              </p>
            </div>
          </section>

          <!-- Payment bar -->
          <section
            class="flex flex-col rounded-xl border border-strong bg-surface p-5 shadow-xs md:p-6"
          >
            <div class="mb-4">
              <h2 class="text-base font-semibold text-heading md:text-lg">
                Payment Methods
              </h2>
              <p class="text-xs text-ink-muted md:text-sm">
                Order volume and non-canceled revenue by payment method in
                {{ currentYearModel }}.
              </p>
            </div>

            <div
              v-if="loadingPayments"
              class="flex flex-1 flex-col justify-between gap-4"
            >
              <div class="space-y-4 rounded-lg bg-elevated p-5">
                <div
                  class="h-8 w-11/12 animate-pulse rounded bg-skeleton"
                ></div>
                <div class="h-8 w-8/12 animate-pulse rounded bg-skeleton"></div>
                <div class="h-8 w-5/12 animate-pulse rounded bg-skeleton"></div>
              </div>
              <div class="grid grid-cols-1 gap-2 md:grid-cols-3">
                <div
                  v-for="cardIndex in 3"
                  :key="cardIndex"
                  class="h-16 animate-pulse rounded-lg bg-skeleton"
                ></div>
              </div>
            </div>
            <div
              v-else-if="paymentData.totalOrders > 0"
              class="flex flex-1 flex-col justify-between gap-4"
            >
              <ApexChart
                type="bar"
                :height="240"
                :series="paymentSeries"
                :options="paymentOptions"
              />

              <div class="grid grid-cols-1 gap-2 md:grid-cols-3">
                <div
                  v-for="item in paymentData.paymentBreakdown"
                  :key="item.key"
                  class="rounded-lg border border-subtle bg-elevated px-3 py-2"
                >
                  <div class="flex items-center gap-1.5">
                    <span
                      class="h-2 w-2 shrink-0 rounded-full"
                      :style="{
                        backgroundColor: getPaymentChartColor(item.key),
                      }"
                    ></span>
                    <p class="truncate text-xs font-medium text-ink-muted">
                      {{ item.label }}
                    </p>
                  </div>
                  <p
                    class="mt-0.5 text-sm font-semibold text-heading tabular-nums"
                  >
                    {{ formatNumber(item.count) }}
                    <span class="text-xs font-normal text-ink-muted"
                      >({{ item.percentage }}%)</span
                    >
                  </p>
                  <p class="text-xs text-ink-muted tabular-nums">
                    {{ formatCompactCurrency(item.revenue) }}
                  </p>
                </div>
              </div>
            </div>
            <div
              v-else
              class="flex h-60 flex-col items-center justify-center gap-2 rounded-lg bg-elevated text-ink-muted"
            >
              <Icon icon="lucide:credit-card" class="h-8 w-8 text-ink-subtle" />
              <p class="text-sm font-medium">
                No payment data for {{ currentYearModel }}
              </p>
            </div>
          </section>
        </div>

        <!-- Monthly table -->
        <section
          class="overflow-hidden rounded-xl border border-strong bg-surface shadow-xs"
        >
          <div
            class="flex flex-col gap-1 border-b border-strong px-5 py-4 md:flex-row md:items-center md:justify-between md:px-6"
          >
            <div>
              <h2 class="text-base font-semibold text-heading md:text-lg">
                Monthly Summary ({{ currentYearModel }})
              </h2>
              <p class="text-xs text-ink-muted">
                Detailed breakdown for all 12 months. Revenue and AOV exclude
                canceled orders.
              </p>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table
              class="w-full min-w-160 border-collapse text-left text-xs md:text-sm"
            >
              <thead>
                <tr
                  class="border-b border-strong bg-elevated text-xs font-semibold tracking-wider text-ink-muted uppercase"
                >
                  <th class="px-5 py-3">Month</th>
                  <th class="px-4 py-3 text-right">Orders</th>
                  <th class="px-4 py-3 text-right">Items Sold</th>
                  <th class="px-4 py-3 text-right">Revenue</th>
                  <th class="px-4 py-3 text-right">Avg Order Value</th>
                  <th class="px-4 py-3 text-right">Delivered</th>
                  <th class="px-5 py-3 text-right">Canceled</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-subtle">
                <tr
                  v-for="row in monthlySummaryRows"
                  :key="row.month"
                  class="transition-colors hover:bg-hover"
                >
                  <td class="px-5 py-3 font-medium text-ink">
                    {{ row.label }} {{ currentYearModel }}
                  </td>
                  <td class="px-4 py-3 text-right text-ink-label tabular-nums">
                    <span
                      v-if="loadingOrders"
                      class="ml-auto block h-4 w-12 animate-pulse rounded bg-skeleton"
                    ></span>
                    <span v-else>{{ formatNumber(row.orders) }}</span>
                  </td>
                  <td class="px-4 py-3 text-right text-ink-label tabular-nums">
                    <span
                      v-if="loadingItemsSold"
                      class="ml-auto block h-4 w-12 animate-pulse rounded bg-skeleton"
                    ></span>
                    <span v-else>{{ formatNumber(row.itemsSold) }}</span>
                  </td>
                  <td
                    class="px-4 py-3 text-right font-semibold text-heading tabular-nums"
                  >
                    <span
                      v-if="loadingRevenue"
                      class="ml-auto block h-4 w-20 animate-pulse rounded bg-skeleton"
                    ></span>
                    <span v-else>{{ formatCurrency(row.revenue) }}</span>
                  </td>
                  <td class="px-4 py-3 text-right text-ink-label tabular-nums">
                    <span
                      v-if="loadingRevenue"
                      class="ml-auto block h-4 w-16 animate-pulse rounded bg-skeleton"
                    ></span>
                    <span v-else>{{
                      formatCurrency(row.averageOrderValue)
                    }}</span>
                  </td>
                  <td class="px-4 py-3 text-right text-success tabular-nums">
                    <span
                      v-if="loadingOrders"
                      class="ml-auto block h-4 w-12 animate-pulse rounded bg-skeleton"
                    ></span>
                    <span v-else>{{ formatNumber(row.deliveredOrders) }}</span>
                  </td>
                  <td class="px-5 py-3 text-right text-cancelled tabular-nums">
                    <span
                      v-if="loadingOrders"
                      class="ml-auto block h-4 w-12 animate-pulse rounded bg-skeleton"
                    ></span>
                    <span v-else>{{ formatNumber(row.canceledOrders) }}</span>
                  </td>
                </tr>
              </tbody>
              <tfoot>
                <tr
                  class="border-t-2 border-strong bg-elevated font-semibold text-heading"
                >
                  <td class="px-5 py-3.5">Total ({{ currentYearModel }})</td>
                  <td class="px-4 py-3.5 text-right tabular-nums">
                    {{
                      loadingOrders ? "—" : formatNumber(orderData.totalOrders)
                    }}
                  </td>
                  <td class="px-4 py-3.5 text-right tabular-nums">
                    {{
                      loadingItemsSold
                        ? "—"
                        : formatNumber(itemSoldData.totalItemsSold)
                    }}
                  </td>
                  <td class="px-4 py-3.5 text-right tabular-nums">
                    {{
                      loadingRevenue
                        ? "—"
                        : formatCurrency(revenueData.totalRevenue)
                    }}
                  </td>
                  <td class="px-4 py-3.5 text-right tabular-nums">
                    {{
                      loadingRevenue ? "—" : formatCurrency(averageOrderValue)
                    }}
                  </td>
                  <td class="px-4 py-3.5 text-right text-success tabular-nums">
                    {{
                      loadingOrders
                        ? "—"
                        : formatNumber(orderData.deliveredOrders)
                    }}
                  </td>
                  <td
                    class="px-5 py-3.5 text-right text-cancelled tabular-nums"
                  >
                    {{
                      loadingOrders
                        ? "—"
                        : formatNumber(orderData.canceledOrders)
                    }}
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
import {
  ref,
  computed,
  onMounted,
  onBeforeUnmount,
  defineAsyncComponent,
} from "vue";
import { Icon } from "@iconify/vue";
import DashboardLayout from "../Layouts/Dashboard/dashboard.vue";
import { formatCurrency } from "../../formatCurrency.js";
import { useTheme } from "../../useTheme.js";

// Theme
const { resolvedTheme, getThemeVar } = useTheme();

// Lazy chart component
const ApexChart = defineAsyncComponent(
  () => import("../Components/ApexChart.vue"),
);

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
  chartEndpoints: {
    type: Object,
    default: () => ({
      revenue: "/dashboard/charts/revenue",
      orders: "/dashboard/charts/orders",
      payments: "/dashboard/charts/payments",
      itemsSold: "/dashboard/charts/items-sold",
    }),
  },
});

// Constants
const monthMeta = [
  { month: 1, shortLabel: "Jan", label: "January" },
  { month: 2, shortLabel: "Feb", label: "February" },
  { month: 3, shortLabel: "Mar", label: "March" },
  { month: 4, shortLabel: "Apr", label: "April" },
  { month: 5, shortLabel: "May", label: "May" },
  { month: 6, shortLabel: "Jun", label: "June" },
  { month: 7, shortLabel: "Jul", label: "July" },
  { month: 8, shortLabel: "Aug", label: "August" },
  { month: 9, shortLabel: "Sep", label: "September" },
  { month: 10, shortLabel: "Oct", label: "October" },
  { month: 11, shortLabel: "Nov", label: "November" },
  { month: 12, shortLabel: "Dec", label: "December" },
];

const emptyRevenueState = () => ({
  totalRevenue: 0,
  validOrders: 0,
  monthlyRevenue: {},
  monthlyValidOrders: {},
  peakMonthLabel: null,
  peakMonthRevenue: 0,
  latestMonthGrowth: null,
  latestMonthLabel: null,
  previousMonthLabel: null,
});

const emptyOrderState = () => ({
  totalOrders: 0,
  validOrders: 0,
  deliveredOrders: 0,
  canceledOrders: 0,
  monthlyOrders: {},
  monthlyDelivered: {},
  monthlyCanceled: {},
  statusBreakdown: [],
});

const emptyPaymentState = () => ({
  totalOrders: 0,
  paymentBreakdown: [],
});

const emptyItemSoldState = () => ({
  totalItemsSold: 0,
  monthlyItemsSold: {},
});

// State
const currentYearModel = ref(props.selectedYear);
const availableYearsList = ref([...props.availableYears]);
const revenueData = ref(emptyRevenueState());
const orderData = ref(emptyOrderState());
const paymentData = ref(emptyPaymentState());
const itemSoldData = ref(emptyItemSoldState());

const loadingRevenue = ref(true);
const loadingOrders = ref(true);
const loadingPayments = ref(true);
const loadingItemsSold = ref(true);
const errorMessage = ref("");
const generatedAt = ref("");

let activeAbortController = null;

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

async function fetchJson(baseUrl, params, signal) {
  const query = new URLSearchParams(params).toString();
  const response = await fetch(`${baseUrl}?${query}`, {
    method: "GET",
    headers: {
      Accept: "application/json",
      "X-Requested-With": "XMLHttpRequest",
    },
    credentials: "same-origin",
    signal,
  });

  if (!response.ok) {
    throw new Error(`Request failed (${response.status})`);
  }

  return response.json();
}

// Data loader
async function loadDashboardCharts(forceRefresh = false) {
  if (activeAbortController) {
    activeAbortController.abort();
  }

  const controller = new AbortController();
  activeAbortController = controller;
  const { signal } = controller;

  const year = currentYearModel.value;

  errorMessage.value = "";
  loadingRevenue.value = true;
  loadingOrders.value = true;
  loadingPayments.value = true;
  loadingItemsSold.value = true;

  const params = { year: String(year) };
  if (forceRefresh) {
    params.refresh = "1";
  }

  try {
    // Load 1: revenue_chart
    const revJson = await fetchJson(
      props.chartEndpoints.revenue,
      params,
      signal,
    );
    if (signal.aborted) return;
    revenueData.value = revJson;
    if (
      Array.isArray(revJson.availableYears) &&
      revJson.availableYears.length > 0
    ) {
      availableYearsList.value = revJson.availableYears;
    }
    generatedAt.value = revJson.generatedAt || generatedAt.value;
    loadingRevenue.value = false;

    // Load 2: order_chart
    const orderJson = await fetchJson(
      props.chartEndpoints.orders,
      params,
      signal,
    );
    if (signal.aborted) return;
    orderData.value = orderJson;
    loadingOrders.value = false;

    // Load 3: payment_chart
    const paymentJson = await fetchJson(
      props.chartEndpoints.payments,
      params,
      signal,
    );
    if (signal.aborted) return;
    paymentData.value = paymentJson;
    loadingPayments.value = false;

    // Load 4: item_sold_chart
    const itemsJson = await fetchJson(
      props.chartEndpoints.itemsSold,
      params,
      signal,
    );
    if (signal.aborted) return;
    itemSoldData.value = itemsJson;
    loadingItemsSold.value = false;
  } catch (error) {
    if (error?.name === "AbortError") {
      return;
    }
    errorMessage.value =
      "Failed to load one or more report charts. Please try again.";
    loadingRevenue.value = false;
    loadingOrders.value = false;
    loadingPayments.value = false;
    loadingItemsSold.value = false;
  } finally {
    if (activeAbortController === controller) {
      activeAbortController = null;
    }
  }
}

// Actions
const handleYearChange = () => {
  const nextUrl = `${window.location.pathname}?year=${encodeURIComponent(currentYearModel.value)}`;
  window.history.replaceState({}, "", nextUrl);
  loadDashboardCharts(false);
};

const handleRefresh = () => {
  loadDashboardCharts(true);
};

// Lifecycle
onMounted(() => {
  loadDashboardCharts(false);
});

onBeforeUnmount(() => {
  if (activeAbortController) {
    activeAbortController.abort();
    activeAbortController = null;
  }
});

// Computed
const isAnyLoading = computed(
  () =>
    loadingRevenue.value ||
    loadingOrders.value ||
    loadingPayments.value ||
    loadingItemsSold.value,
);

const hasRevenueOrOrders = computed(
  () =>
    Number(revenueData.value.totalRevenue || 0) > 0 ||
    Number(orderData.value.totalOrders || 0) > 0,
);

const averageOrderValue = computed(() => {
  const validOrders = Number(revenueData.value.validOrders || 0);
  if (validOrders <= 0) return 0;
  return Number(revenueData.value.totalRevenue || 0) / validOrders;
});

const averageItemsPerOrder = computed(() => {
  const validOrders = Number(
    revenueData.value.validOrders || orderData.value.validOrders || 0,
  );
  if (validOrders <= 0) return "0.0";
  return (Number(itemSoldData.value.totalItemsSold || 0) / validOrders).toFixed(
    1,
  );
});

const monthlySummaryRows = computed(() =>
  monthMeta.map((info) => {
    const rev = Number(revenueData.value.monthlyRevenue?.[info.month] ?? 0);
    const valid = Number(
      revenueData.value.monthlyValidOrders?.[info.month] ?? 0,
    );
    return {
      month: info.month,
      shortLabel: info.shortLabel,
      label: info.label,
      orders: Number(orderData.value.monthlyOrders?.[info.month] ?? 0),
      itemsSold: Number(itemSoldData.value.monthlyItemsSold?.[info.month] ?? 0),
      revenue: rev,
      averageOrderValue: valid > 0 ? rev / valid : 0,
      deliveredOrders: Number(
        orderData.value.monthlyDelivered?.[info.month] ?? 0,
      ),
      canceledOrders: Number(
        orderData.value.monthlyCanceled?.[info.month] ?? 0,
      ),
    };
  }),
);

const monthLabels = monthMeta.map((item) => item.shortLabel);

// Chart theme
const chartPalette = computed(() => {
  const isLight = resolvedTheme.value === "light";

  return {
    primary: getThemeVar("--theme-chart-primary"),
    secondary: getThemeVar("--theme-chart-secondary"),
    tertiary: getThemeVar("--theme-chart-tertiary"),
    success: getThemeVar("--theme-chart-success"),
    info: getThemeVar("--theme-chart-info"),
    warning: getThemeVar("--theme-chart-warning"),
    danger: getThemeVar("--theme-chart-danger"),
    neutral: getThemeVar("--theme-chart-neutral"),
    grid: getThemeVar("--theme-chart-grid"),
    axis: getThemeVar("--theme-chart-axis"),
    stroke: getThemeVar("--theme-chart-stroke"),
    total: getThemeVar("--theme-chart-total"),
    isLight,
  };
});

const getStatusChartColor = (statusKey) => {
  const palette = chartPalette.value;
  const colorMap = {
    delivered: palette.success,
    shipped: palette.info,
    processing: palette.warning,
    new: palette.neutral,
    canceled: palette.danger,
  };

  return colorMap[statusKey] || palette.neutral;
};

const getPaymentChartColor = (paymentKey) => {
  const palette = chartPalette.value;
  const colorMap = {
    ewallet: palette.primary,
    bank_transfer: palette.secondary,
    card: palette.tertiary,
  };

  return colorMap[paymentKey] || palette.neutral;
};

// Combo chart
const revenueOrdersSeries = computed(() => [
  {
    name: "Revenue",
    type: "column",
    data: monthlySummaryRows.value.map((item) => Number(item.revenue || 0)),
  },
  {
    name: "Orders",
    type: "line",
    data: monthlySummaryRows.value.map((item) => Number(item.orders || 0)),
  },
]);

const revenueOrdersOptions = computed(() => {
  const palette = chartPalette.value;

  return {
    chart: {
      type: "line",
      fontFamily: "Instrument Sans, ui-sans-serif, system-ui, sans-serif",
      toolbar: { show: false },
      zoom: { enabled: false },
      background: "transparent",
    },
    colors: [palette.primary, palette.success],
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
      strokeColors: palette.stroke,
      hover: { sizeOffset: 2 },
    },
    dataLabels: { enabled: false },
    legend: {
      show: false,
      labels: { colors: palette.axis },
    },
    grid: {
      borderColor: palette.grid,
      strokeDashArray: 4,
      padding: { left: 8, right: 8 },
    },
    xaxis: {
      categories: monthLabels,
      axisBorder: { show: false },
      axisTicks: { show: false },
      labels: {
        style: { colors: palette.axis, fontSize: "12px" },
      },
    },
    yaxis: [
      {
        seriesName: "Revenue",
        labels: {
          style: { colors: palette.axis, fontSize: "12px" },
          formatter: (val) => formatCompactCurrency(val),
        },
      },
      {
        opposite: true,
        seriesName: "Orders",
        labels: {
          style: { colors: palette.success, fontSize: "12px" },
          formatter: (val) => formatCompactNumber(val),
        },
      },
    ],
    tooltip: {
      theme: palette.isLight ? "light" : "dark",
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
  };
});

// Status donut
const statusSeries = computed(() =>
  orderData.value.statusBreakdown.map((item) => Number(item.count || 0)),
);

const statusOptions = computed(() => {
  const palette = chartPalette.value;

  return {
    chart: {
      type: "donut",
      fontFamily: "Instrument Sans, ui-sans-serif, system-ui, sans-serif",
      background: "transparent",
    },
    labels: orderData.value.statusBreakdown.map((item) => item.label),
    colors: orderData.value.statusBreakdown.map((item) =>
      getStatusChartColor(item.key),
    ),
    legend: {
      show: false,
      labels: { colors: palette.axis },
    },
    stroke: {
      width: 2,
      colors: [palette.stroke],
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
              color: palette.axis,
            },
            value: {
              show: true,
              fontSize: "18px",
              fontWeight: 700,
              color: palette.total,
              formatter: (val) => formatNumber(val),
            },
            total: {
              show: true,
              label: "Total Orders",
              fontSize: "12px",
              color: palette.axis,
              formatter: () => formatNumber(orderData.value.totalOrders || 0),
            },
          },
        },
      },
    },
    tooltip: {
      theme: palette.isLight ? "light" : "dark",
      y: {
        formatter: (val) => `${formatNumber(val)} orders`,
      },
    },
  };
});

// Payment bar
const paymentSeries = computed(() => [
  {
    name: "Orders",
    data: paymentData.value.paymentBreakdown.map((item) =>
      Number(item.count || 0),
    ),
  },
]);

const paymentOptions = computed(() => {
  const palette = chartPalette.value;

  return {
    chart: {
      type: "bar",
      fontFamily: "Instrument Sans, ui-sans-serif, system-ui, sans-serif",
      toolbar: { show: false },
      background: "transparent",
    },
    colors: paymentData.value.paymentBreakdown.map((item) =>
      getPaymentChartColor(item.key),
    ),
    plotOptions: {
      bar: {
        horizontal: true,
        distributed: true,
        barHeight: "55%",
        borderRadius: 6,
        borderRadiusApplication: "end",
      },
    },
    legend: {
      show: false,
      labels: { colors: palette.axis },
    },
    dataLabels: {
      enabled: true,
      textAnchor: "start",
      offsetX: 6,
      style: {
        fontSize: "12px",
        fontWeight: 600,
        colors: [palette.primary],
      },
      formatter: (val) => formatCompactNumber(val),
    },
    grid: {
      borderColor: palette.grid,
      strokeDashArray: 4,
      xaxis: { lines: { show: true } },
      yaxis: { lines: { show: false } },
    },
    xaxis: {
      categories: paymentData.value.paymentBreakdown.map((item) => item.label),
      axisBorder: { show: false },
      axisTicks: { show: false },
      labels: {
        style: { colors: palette.axis, fontSize: "12px" },
        formatter: (val) => formatCompactNumber(val),
      },
    },
    yaxis: {
      labels: {
        style: { colors: palette.primary, fontSize: "12px", fontWeight: 500 },
      },
    },
    tooltip: {
      theme: palette.isLight ? "light" : "dark",
      y: {
        formatter: (val, { dataPointIndex }) => {
          const entry = paymentData.value.paymentBreakdown[dataPointIndex];
          const revenueText = entry
            ? ` · ${formatCurrency(entry.revenue)}`
            : "";
          return `${formatNumber(val)} orders${revenueText}`;
        },
      },
    },
  };
});
</script>
