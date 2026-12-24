<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-slate-50 text-gray-900 flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 flex flex-col gap-6 md:p-6 lg:p-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-gray-500 md:text-sm">
          <Link
            href="/dashboard/customers"
            class="hover:text-gray-900 transition-colors"
          >
            Customers
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-gray-400" />
          <p class="text-gray-700 font-medium">@{{ customer.username }}</p>
        </nav>

        <!-- Header -->
        <div
          class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between"
        >
          <div class="flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2">
              <h1
                class="text-2xl font-bold tracking-tight text-gray-950 md:text-3xl"
              >
                {{ customer.name }}
              </h1>
              <Badge
                :label="customer.deleted_at ? 'Deleted' : 'Active'"
                :variant="customer.deleted_at ? 'rose' : 'emerald'"
              />
              <Badge
                :label="customer.provider_auth === 'google' ? 'Google' : 'Email'"
                :variant="customer.provider_auth === 'google' ? 'blue' : 'default'"
              />
            </div>
            <p class="text-xs text-gray-500 md:text-sm">
              Bergabung pada {{ formatDateTime(customer.created_at) }}
              <span v-if="!isAdmin"> · Ringkasan khusus toko Anda</span>
            </p>
          </div>

          <div class="flex flex-wrap items-center justify-end gap-2">
            <Button
              href="/dashboard/customers"
              variant="third"
              size="md"
              icon="lucide:arrow-left"
            >
              Back
            </Button>
            <Button
              v-if="can('users.update') && !customer.deleted_at"
              :href="`/dashboard/users/edit/${customer.username}`"
              variant="third"
              size="md"
              icon="lucide:user-cog"
            >
              Edit Akun di Users
            </Button>
            <Button
              v-if="can('customers.reset_password') && !customer.deleted_at"
              type="button"
              variant="third"
              size="md"
              icon="lucide:key-round"
              @click="confirmResetPassword"
            >
              Reset Password
            </Button>
            <Button
              v-if="can('customers.delete') && !customer.deleted_at"
              type="button"
              variant="third"
              size="md"
              icon="lucide:trash-2"
              @click="confirmDelete"
            >
              Delete
            </Button>
          </div>
        </div>

        <!-- Summary stats -->
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
          <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
              {{ isAdmin ? "Total Orders" : "Store Orders" }}
            </p>
            <p class="mt-2 text-2xl font-bold text-gray-950">
              {{ stats.orders_count ?? 0 }}
            </p>
          </div>

          <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
              Completed Orders
            </p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">
              {{ stats.completed_orders_count ?? 0 }}
            </p>
          </div>

          <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
              {{ isAdmin ? "Total Spent" : "Store Spent" }}
            </p>
            <p class="mt-2 text-2xl font-bold text-gray-950">
              {{ formatCurrency(stats.total_spent ?? 0) }}
            </p>
          </div>

          <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-5">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
              Saved Addresses
            </p>
            <p class="mt-2 text-2xl font-bold text-gray-950">
              {{ stats.addresses_count ?? addresses.length }}
            </p>
          </div>
        </div>

        <!-- Main content grid -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:items-start">
          <!-- Account info (read-only) -->
          <section
            class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-6 lg:col-span-1"
          >
            <div class="flex items-center justify-between pb-4 border-b border-gray-100">
              <div class="flex items-center gap-2">
                <Icon icon="lucide:user-round" class="h-5 w-5 text-gray-700" />
                <h2 class="text-base font-semibold text-gray-950">
                  Account Information
                </h2>
              </div>
              <Badge label="Read Only" variant="default" />
            </div>

            <div class="mt-4 space-y-3 text-sm">
              <div class="flex flex-col gap-0.5">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-400">
                  Name
                </p>
                <p class="font-medium text-gray-900">{{ customer.name || "-" }}</p>
              </div>

              <div class="flex flex-col gap-0.5">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-400">
                  Username
                </p>
                <p class="font-mono text-gray-800">@{{ customer.username || "-" }}</p>
              </div>

              <div class="flex flex-col gap-0.5">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-400">
                  Email
                </p>
                <p class="text-gray-800 break-all">{{ customer.email || "-" }}</p>
              </div>

              <div class="flex flex-col gap-0.5">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-400">
                  Phone Number
                </p>
                <p class="text-gray-800">{{ customer.number_phone || "-" }}</p>
              </div>

              <div class="flex flex-col gap-0.5">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-400">
                  Role
                </p>
                <p class="text-gray-800">{{ customer.role?.name || "Customer" }}</p>
              </div>
            </div>

            <div
              class="mt-5 rounded-lg border border-gray-200 bg-gray-50 p-3 text-xs text-gray-600"
            >
              Data akun customer bersifat read-only. Untuk mengubah nama, username, email, atau nomor telepon, gunakan menu
              <Link
                v-if="can('users.update') && !customer.deleted_at"
                :href="`/dashboard/users/edit/${customer.username}`"
                class="font-semibold text-gray-900 underline"
              >
                Users
              </Link>
              <span v-else class="font-semibold text-gray-900">Users</span>.
            </div>
          </section>

          <!-- Right column: addresses + checkout history -->
          <div class="flex flex-col gap-6 lg:col-span-2">
            <!-- Shipping addresses -->
            <section
              class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-6"
            >
              <div
                class="flex flex-col gap-3 pb-4 border-b border-gray-100 md:flex-row md:items-center md:justify-between"
              >
                <div class="flex items-center gap-2">
                  <Icon icon="lucide:map-pin" class="h-5 w-5 text-gray-700" />
                  <h2 class="text-base font-semibold text-gray-950">
                    Shipping Addresses ({{ addresses.length }})
                  </h2>
                </div>
                <Button
                  v-if="canManageAddresses"
                  type="button"
                  variant="second"
                  size="md"
                  icon="lucide:plus"
                  class="self-end md:self-auto"
                  @click="openCreateAddressForm"
                >
                  Add Address
                </Button>
              </div>

              <!-- Inline address form (admin only) -->
              <form
                v-if="canManageAddresses && isAddressFormOpen"
                class="mt-4 rounded-xl border border-gray-200 bg-gray-50 p-4 flex flex-col gap-4"
                @submit.prevent="submitAddressForm"
              >
                <div class="flex items-center justify-between">
                  <h3 class="text-sm font-semibold text-gray-900">
                    {{ editingAddressId ? "Edit Address" : "Add New Address" }}
                  </h3>
                  <button
                    type="button"
                    class="rounded-lg p-1 text-gray-400 hover:bg-gray-200 hover:text-gray-700 cursor-pointer"
                    aria-label="Close address form"
                    @click="closeAddressForm"
                  >
                    <Icon icon="lucide:x" class="h-4 w-4" />
                  </button>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                  <!-- Label -->
                  <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium text-gray-700">
                      Label
                    </label>
                    <input
                      name="label"
                      v-model="addressForm.label"
                      type="text"
                      placeholder="home / office"
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                      :class="{ 'border-red-500': addressForm.errors.label }"
                    />
                    <p v-if="addressForm.errors.label" class="text-xs text-red-500">
                      {{ addressForm.errors.label }}
                    </p>
                  </div>

                  <!-- Zip code -->
                  <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium text-gray-700">
                      Zip Code
                    </label>
                    <input
                      name="zip_code"
                      v-model="addressForm.zip_code"
                      type="text"
                      required
                      placeholder="10220"
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                      :class="{ 'border-red-500': addressForm.errors.zip_code }"
                    />
                    <p v-if="addressForm.errors.zip_code" class="text-xs text-red-500">
                      {{ addressForm.errors.zip_code }}
                    </p>
                  </div>

                  <!-- Address -->
                  <div class="flex flex-col gap-1 md:col-span-2">
                    <label class="text-xs font-medium text-gray-700">
                      Full Address
                    </label>
                    <textarea
                      name="address"
                      v-model="addressForm.address"
                      rows="2"
                      required
                      placeholder="Jalan, nomor rumah, RT/RW..."
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                      :class="{ 'border-red-500': addressForm.errors.address }"
                    ></textarea>
                    <p v-if="addressForm.errors.address" class="text-xs text-red-500">
                      {{ addressForm.errors.address }}
                    </p>
                  </div>

                  <!-- Province -->
                  <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium text-gray-700">
                      Province ID
                    </label>
                    <input
                      name="province_id"
                      v-model="addressForm.province_id"
                      type="text"
                      required
                      placeholder="Contoh: 31 / DKI Jakarta"
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                      :class="{ 'border-red-500': addressForm.errors.province_id }"
                    />
                    <p v-if="addressForm.errors.province_id" class="text-xs text-red-500">
                      {{ addressForm.errors.province_id }}
                    </p>
                  </div>

                  <!-- City -->
                  <div class="flex flex-col gap-1">
                    <label class="text-xs font-medium text-gray-700">
                      City ID
                    </label>
                    <input
                      name="city_id"
                      v-model="addressForm.city_id"
                      type="text"
                      required
                      placeholder="Contoh: 3171 / Jakarta Pusat"
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                      :class="{ 'border-red-500': addressForm.errors.city_id }"
                    />
                    <p v-if="addressForm.errors.city_id" class="text-xs text-red-500">
                      {{ addressForm.errors.city_id }}
                    </p>
                  </div>

                  <!-- Subdistrict -->
                  <div class="flex flex-col gap-1 md:col-span-2">
                    <label class="text-xs font-medium text-gray-700">
                      Subdistrict ID
                    </label>
                    <input
                      name="subdistrict_id"
                      v-model="addressForm.subdistrict_id"
                      type="text"
                      required
                      placeholder="Contoh: 317101 / Tanah Abang"
                      class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900"
                      :class="{ 'border-red-500': addressForm.errors.subdistrict_id }"
                    />
                    <p v-if="addressForm.errors.subdistrict_id" class="text-xs text-red-500">
                      {{ addressForm.errors.subdistrict_id }}
                    </p>
                  </div>
                </div>

                <!-- Primary toggle -->
                <label class="inline-flex items-center gap-2 text-xs font-medium text-gray-700 cursor-pointer w-fit">
                  <input
                    v-model="addressForm.is_primary"
                    type="checkbox"
                    class="h-4 w-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900 cursor-pointer"
                  />
                  <span>Jadikan alamat utama (Primary)</span>
                </label>

                <div class="flex flex-wrap items-center justify-end gap-2">
                  <Button
                    type="button"
                    variant="third"
                    size="md"
                    @click="closeAddressForm"
                  >
                    Cancel
                  </Button>
                  <Button
                    type="submit"
                    variant="second"
                    size="md"
                    :loading="addressForm.processing"
                  >
                    {{ editingAddressId ? "Save Changes" : "Save Address" }}
                  </Button>
                </div>
              </form>

              <!-- Address cards -->
              <div
                v-if="addresses.length > 0"
                class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2"
              >
                <div
                  v-for="addressItem in addresses"
                  :key="addressItem.id_user_address"
                  class="rounded-lg border p-4 flex flex-col justify-between gap-3"
                  :class="
                    addressItem.is_primary
                      ? 'border-gray-900 bg-gray-50'
                      : 'border-gray-200 bg-white'
                  "
                >
                  <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-xs font-semibold uppercase tracking-wide text-gray-600">
                        {{ addressItem.label || "Saved Address" }}
                      </span>
                      <Badge
                        v-if="addressItem.is_primary"
                        label="Primary"
                        variant="emerald"
                      />
                    </div>
                    <p class="text-sm text-gray-900 leading-relaxed">
                      {{ addressItem.address }}
                    </p>
                    <p class="text-xs text-gray-500">
                      Kode Pos: {{ addressItem.zip_code }}
                    </p>
                    <p class="text-xs text-gray-400">
                      Prov: {{ addressItem.province_id }} · Kota: {{ addressItem.city_id }} · Kec: {{ addressItem.subdistrict_id }}
                    </p>
                  </div>

                  <!-- Admin address actions -->
                  <div
                    v-if="canManageAddresses"
                    class="pt-3 border-t border-gray-200 flex flex-wrap items-center justify-end gap-2"
                  >
                    <button
                      v-if="!addressItem.is_primary"
                      type="button"
                      class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 transition-colors cursor-pointer"
                      @click="setPrimaryAddress(addressItem)"
                    >
                      Set Primary
                    </button>
                    <button
                      type="button"
                      class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 transition-colors cursor-pointer"
                      @click="openEditAddressForm(addressItem)"
                    >
                      Edit
                    </button>
                    <button
                      type="button"
                      class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-100 transition-colors cursor-pointer"
                      @click="confirmDeleteAddress(addressItem)"
                    >
                      Delete
                    </button>
                  </div>
                </div>
              </div>

              <div
                v-else
                class="mt-4 rounded-lg border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-xs text-gray-500 md:text-sm"
              >
                Belum ada alamat pengiriman tersimpan untuk customer ini.
              </div>
            </section>

            <!-- Checkout history -->
            <section
              class="rounded-xl border border-gray-200 bg-white p-4 shadow-xs md:p-6"
            >
              <div class="flex items-center justify-between pb-4 border-b border-gray-100">
                <div class="flex items-center gap-2">
                  <Icon icon="lucide:shopping-bag" class="h-5 w-5 text-gray-700" />
                  <h2 class="text-base font-semibold text-gray-950">
                    Checkout History ({{ checkouts.length }})
                  </h2>
                </div>
                <span class="text-xs text-gray-500">
                  20 transaksi terbaru
                </span>
              </div>

              <div v-if="checkouts.length > 0" class="divide-y divide-gray-100">
                <div
                  v-for="order in checkouts"
                  :key="order.id_checkout"
                  class="py-4 flex flex-col gap-3 md:flex-row md:items-center md:justify-between"
                >
                  <div class="flex flex-col gap-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                      <Link
                        :href="`/dashboard/checkouts/detail/${order.id_checkout}`"
                        class="font-mono text-sm font-semibold text-gray-950 hover:text-gray-600 transition-colors"
                      >
                        #{{ order.checkout_code }}
                      </Link>
                      <Badge
                        :label="formatLabel(order.status)"
                        :variant="statusBadgeVariant(order.status)"
                      />
                      <Badge
                        :label="formatLabel(order.payment_status)"
                        :variant="paymentBadgeVariant(order.payment_status)"
                      />
                    </div>
                    <p class="text-xs text-gray-500">
                      {{ formatDateTime(order.created_at) }} · {{ order.items_count ?? 0 }} item · {{ formatLabel(order.source) }}
                    </p>
                  </div>

                  <div class="flex items-center justify-end gap-3">
                    <p class="text-sm font-bold text-gray-950">
                      {{
                        formatCurrency(
                          isAdmin ? order.total_price : order.store_subtotal,
                        )
                      }}
                    </p>
                    <Link
                      :href="`/dashboard/checkouts/detail/${order.id_checkout}`"
                      class="inline-flex items-center gap-1.5 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors"
                    >
                      <span>Detail</span>
                      <Icon icon="lucide:chevron-right" class="h-4 w-4" />
                    </Link>
                  </div>
                </div>
              </div>

              <div
                v-else
                class="mt-4 rounded-lg border border-dashed border-gray-300 bg-gray-50 p-6 text-center text-xs text-gray-500 md:text-sm"
              >
                Customer ini belum memiliki riwayat transaksi checkout.
              </div>
            </section>
          </div>
        </div>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { computed, ref } from "vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";
import Badge from "../../Components/badge.vue";
import { usePermission } from "../../../usePermission.js";
import { formatCurrency } from "../../../formatCurrency.js";

// Props
const props = defineProps({
  customer: {
    type: Object,
    required: true,
  },
  addresses: {
    type: Array,
    default: () => [],
  },
  checkouts: {
    type: Array,
    default: () => [],
  },
  stats: {
    type: Object,
    default: () => ({}),
  },
  is_admin: {
    type: Boolean,
    default: false,
  },
});

// Permissions
const { can } = usePermission();
const isAdmin = computed(() => Boolean(props.is_admin));
const canManageAddresses = computed(
  () => can("customers.update") && !props.customer.deleted_at,
);

// Address form state
const isAddressFormOpen = ref(false);
const editingAddressId = ref(null);

const addressForm = useForm({
  label: "home",
  address: "",
  zip_code: "",
  province_id: "",
  city_id: "",
  subdistrict_id: "",
  is_primary: false,
});

function openCreateAddressForm() {
  editingAddressId.value = null;
  addressForm.reset();
  addressForm.clearErrors();
  addressForm.label = "home";
  addressForm.is_primary = props.addresses.length === 0;
  isAddressFormOpen.value = true;
}

function openEditAddressForm(addressItem) {
  editingAddressId.value = addressItem.id_user_address;
  addressForm.clearErrors();
  addressForm.label = addressItem.label || "";
  addressForm.address = addressItem.address || "";
  addressForm.zip_code = addressItem.zip_code || "";
  addressForm.province_id = addressItem.province_id || "";
  addressForm.city_id = addressItem.city_id || "";
  addressForm.subdistrict_id = addressItem.subdistrict_id || "";
  addressForm.is_primary = Boolean(addressItem.is_primary);
  isAddressFormOpen.value = true;
}

function closeAddressForm() {
  isAddressFormOpen.value = false;
  editingAddressId.value = null;
  addressForm.clearErrors();
}

function submitAddressForm() {
  const basePath = `/dashboard/customers/${props.customer.username}/addresses`;

  if (editingAddressId.value) {
    addressForm.put(`${basePath}/${editingAddressId.value}`, {
      preserveScroll: true,
      onSuccess: () => {
        closeAddressForm();
      },
    });
    return;
  }

  addressForm.post(basePath, {
    preserveScroll: true,
    onSuccess: () => {
      closeAddressForm();
    },
  });
}

function setPrimaryAddress(addressItem) {
  router.put(
    `/dashboard/customers/${props.customer.username}/addresses/${addressItem.id_user_address}`,
    {
      label: addressItem.label || "",
      address: addressItem.address,
      zip_code: addressItem.zip_code,
      province_id: addressItem.province_id,
      city_id: addressItem.city_id,
      subdistrict_id: addressItem.subdistrict_id,
      is_primary: true,
    },
    { preserveScroll: true },
  );
}

async function confirmDeleteAddress(addressItem) {
  const result = await Swal.fire({
    title: "Hapus alamat?",
    text: `Alamat "${addressItem.address}" akan dihapus dari daftar alamat customer.`,
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#dc2626",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Ya, hapus",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.delete(
      `/dashboard/customers/${props.customer.username}/addresses/${addressItem.id_user_address}`,
      { preserveScroll: true },
    );
  }
}

// Account actions
async function confirmResetPassword() {
  const result = await Swal.fire({
    title: "Reset password customer?",
    text: `Password untuk ${props.customer.name} (@${props.customer.username}) akan direset ke password default sistem.`,
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#111827",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Ya, reset",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.put(`/dashboard/customers/reset-password/${props.customer.username}`);
  }
}

async function confirmDelete() {
  const result = await Swal.fire({
    title: "Hapus customer?",
    text: `Akun customer ${props.customer.name} (@${props.customer.username}) akan dipindahkan ke daftar terhapus.`,
    icon: "warning",
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonColor: "#dc2626",
    cancelButtonColor: "#9ca3af",
    confirmButtonText: "Ya, hapus",
    cancelButtonText: "Batal",
  });

  if (result.isConfirmed) {
    router.delete(`/dashboard/customers/delete/${props.customer.username}`);
  }
}

// Formatters
function formatLabel(rawValue) {
  if (!rawValue) return "-";
  return String(rawValue)
    .replace(/_/g, " ")
    .replace(/\b\w/g, (char) => char.toUpperCase());
}

function formatDateTime(rawDate) {
  if (!rawDate) return "-";
  const dateObj = new Date(rawDate);
  if (Number.isNaN(dateObj.getTime())) return rawDate;
  return new Intl.DateTimeFormat("id-ID", {
    day: "2-digit",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  }).format(dateObj);
}

function statusBadgeVariant(status) {
  if (status === "delivered" || status === "shipped") return "emerald";
  if (status === "processing") return "amber";
  if (status === "canceled") return "rose";
  return "blue";
}

function paymentBadgeVariant(paymentStatus) {
  if (paymentStatus === "paid") return "emerald";
  if (paymentStatus === "unpaid") return "amber";
  return "default";
}
</script>
