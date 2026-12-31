<template>
  <!-- Layout -->
  <DashboardLayout
    class="min-h-screen bg-dashboard text-ink flex flex-col font-sans"
  >
    <!-- Content wrapper -->
    <div class="flex flex-1 relative">
      <!-- Main -->
      <main class="flex-1 w-full min-w-0 p-4 flex flex-col gap-6 md:p-6 lg:p-8">
        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-ink-muted md:text-sm">
          <Link
            href="/dashboard/checkouts"
            class="hover:text-ink transition-colors"
          >
            Checkouts
          </Link>
          <Icon icon="lucide:chevron-right" class="w-3.5 h-3.5 text-ink-subtle" />
          <p class="text-ink-label font-medium">Create</p>
        </nav>

        <!-- Header -->
        <div
          class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between"
        >
          <div class="flex flex-col gap-1">
            <h1
              class="text-2xl font-bold tracking-tight text-heading md:text-3xl"
            >
              Create Checkout
            </h1>
            <p class="text-xs text-ink-muted md:text-sm">
              Buat checkout manual untuk customer dengan stok dan diskon otomatis dari server.
            </p>
          </div>
          <Button
            href="/dashboard/checkouts"
            variant="third"
            size="md"
            icon="lucide:arrow-left"
            class="self-end md:self-auto"
          >
            Back to Checkouts
          </Button>
        </div>

        <!-- Form -->
        <form @submit.prevent="submitCheckout">
          <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:items-start">
            <!-- Left column -->
            <div class="flex flex-col gap-6 lg:col-span-2">
              <!-- Customer & recipient -->
              <section
                class="rounded-xl border border-strong bg-surface p-4 shadow-xs flex flex-col gap-4 md:p-6"
              >
                <div class="flex items-center gap-2">
                  <Icon icon="lucide:user" class="h-4 w-4 text-ink" />
                  <h2 class="text-base font-semibold text-heading">
                    Customer & Recipient
                  </h2>
                </div>

                <!-- Customer search -->
                <div class="flex flex-col gap-1.5">
                  <label class="text-sm font-medium text-ink-strong">
                    Customer
                  </label>
                  <input
                    v-model="userSearch"
                    type="text"
                    placeholder="Cari nama, username, email, atau nomor HP..."
                    class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                    @input="handleUserSearch"
                  />
                  <div class="relative">
                    <select
                      v-model="form.user_id"
                      required
                      class="w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                      :class="{ 'border-danger': form.errors.user_id }"
                      @change="handleCustomerChange"
                    >
                      <option value="">Pilih customer</option>
                      <option
                        v-for="userItem in userOptions"
                        :key="userItem.id_user"
                        :value="userItem.id_user"
                      >
                        {{ userItem.name }} ({{ userItem.email }})
                      </option>
                    </select>
                    <Icon
                      icon="lucide:chevron-down"
                      class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                    />
                  </div>
                  <p v-if="isSearchingUsers" class="text-xs text-ink-subtle">
                    Mencari customer...
                  </p>
                  <p v-if="form.errors.user_id" class="text-xs text-danger">
                    {{ form.errors.user_id }}
                  </p>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-ink-strong">
                      Recipient Name
                    </label>
                    <input
                      v-model="form.recipient_name"
                      type="text"
                      required
                      class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                      :class="{ 'border-danger': form.errors.recipient_name }"
                    />
                    <p
                      v-if="form.errors.recipient_name"
                      class="text-xs text-danger"
                    >
                      {{ form.errors.recipient_name }}
                    </p>
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-ink-strong">
                      Phone
                    </label>
                    <input
                      v-model="form.recipient_phone"
                      type="text"
                      class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                      :class="{ 'border-danger': form.errors.recipient_phone }"
                    />
                    <p
                      v-if="form.errors.recipient_phone"
                      class="text-xs text-danger"
                    >
                      {{ form.errors.recipient_phone }}
                    </p>
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-ink-strong">
                      Email
                    </label>
                    <input
                      v-model="form.recipient_email"
                      type="email"
                      class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                      :class="{ 'border-danger': form.errors.recipient_email }"
                    />
                    <p
                      v-if="form.errors.recipient_email"
                      class="text-xs text-danger"
                    >
                      {{ form.errors.recipient_email }}
                    </p>
                  </div>
                </div>
              </section>

              <!-- Shipping address -->
              <section
                class="rounded-xl border border-strong bg-surface p-4 shadow-xs flex flex-col gap-4 md:p-6"
              >
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-2">
                    <Icon icon="lucide:map-pin" class="h-4 w-4 text-ink" />
                    <h2 class="text-base font-semibold text-heading">
                      Shipping Address
                    </h2>
                  </div>
                  <button
                    v-if="form.user_address_id"
                    type="button"
                    class="rounded-lg border border-strong bg-surface px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors cursor-pointer"
                    @click="clearSelectedAddress"
                  >
                    Input manual
                  </button>
                </div>

                <!-- Saved address cards -->
                <div v-if="savedAddresses.length > 0" class="grid grid-cols-1 gap-3 md:grid-cols-2">
                  <button
                    v-for="addressItem in savedAddresses"
                    :key="addressItem.id_user_address"
                    type="button"
                    class="flex flex-col gap-2 rounded-lg border p-4 text-left transition-all"
                    :class="
                      form.user_address_id === addressItem.id_user_address
                        ? 'border-primary ring-1 ring-primary bg-surface'
                        : 'border-strong hover:border-focus bg-surface'
                    "
                    @click="selectSavedAddress(addressItem)"
                  >
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-sm font-semibold text-heading">
                        {{ addressItem.label || "Address" }}
                      </span>
                      <span
                        v-if="addressItem.is_primary"
                        class="rounded-full bg-primary px-2 py-0.5 text-xs font-medium text-primary-ink"
                      >
                        Primary
                      </span>
                    </div>
                    <p class="text-xs text-ink-secondary leading-relaxed">
                      {{ addressItem.address }}
                    </p>
                    <div class="flex items-center justify-between text-xs text-ink-muted">
                      <span>ZIP: {{ addressItem.zip_code || "-" }}</span>
                      <Icon
                        v-if="form.user_address_id === addressItem.id_user_address"
                        icon="lucide:check-circle-2"
                        class="h-4 w-4 text-primary"
                      />
                    </div>
                  </button>
                </div>

                <p v-else-if="isLoadingAddresses" class="text-xs text-ink-subtle">
                  Memuat alamat tersimpan...
                </p>

                <!-- Manual address -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                  <div class="flex flex-col gap-1.5 md:col-span-2">
                    <label class="text-sm font-medium text-ink-strong">
                      Full Address
                    </label>
                    <textarea
                      v-model="form.shipping_address"
                      required
                      rows="3"
                      placeholder="Masukkan alamat lengkap pengiriman..."
                      class="resize-none w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                      :class="{ 'border-danger': form.errors.shipping_address }"
                    />
                    <p
                      v-if="form.errors.shipping_address"
                      class="text-xs text-danger"
                    >
                      {{ form.errors.shipping_address }}
                    </p>
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-ink-strong">
                      ZIP Code
                    </label>
                    <input
                      v-model="form.shipping_zip_code"
                      type="text"
                      class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                    />
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-ink-strong">
                      Label
                    </label>
                    <input
                      v-model="form.shipping_label"
                      type="text"
                      placeholder="Home / Office"
                      class="w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                    />
                  </div>
                </div>
              </section>

              <!-- Checkout items -->
              <section
                class="rounded-xl border border-strong bg-surface p-4 shadow-xs flex flex-col gap-4 md:p-6"
              >
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-2">
                    <Icon
                      icon="lucide:shopping-bag"
                      class="h-4 w-4 text-ink"
                    />
                    <h2 class="text-base font-semibold text-heading">
                      Checkout Items ({{ selectedItems.length }})
                    </h2>
                  </div>
                  <span v-if="!is_admin" class="text-xs text-ink-muted">
                    Produk dari toko Anda
                  </span>
                </div>

                <!-- Variant search -->
                <div class="flex flex-col gap-2">
                  <div class="relative">
                    <Icon
                      icon="lucide:search"
                      class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                    />
                    <input
                      v-model="variantSearch"
                      type="text"
                      placeholder="Cari SKU, nama varian, warna, atau ukuran..."
                      class="w-full rounded-lg border border-input bg-input pl-9 pr-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                      @input="handleVariantSearch"
                    />
                  </div>

                  <p v-if="isSearchingVariants" class="text-xs text-ink-subtle">
                    Mencari varian produk...
                  </p>

                  <!-- Search results -->
                  <div
                    v-if="variantResults.length > 0"
                    class="max-h-72 overflow-y-auto rounded-lg border border-strong divide-y divide-subtle"
                  >
                    <div
                      v-for="variantItem in variantResults"
                      :key="variantItem.id_product_variant"
                      class="flex items-center justify-between gap-3 p-3 hover:bg-hover"
                    >
                      <div class="flex items-center gap-3 min-w-0">
                        <div
                          class="h-12 w-12 shrink-0 overflow-hidden rounded border border-subtle bg-elevated"
                        >
                          <img
                            v-if="resolveImageUrl(variantItem.image_path)"
                            :src="resolveImageUrl(variantItem.image_path)"
                            :alt="variantItem.name"
                            class="h-full w-full object-cover"
                          />
                          <div
                            v-else
                            class="flex h-full w-full items-center justify-center text-ink-subtle"
                          >
                            <Icon icon="lucide:image-off" class="h-4 w-4" />
                          </div>
                        </div>
                        <div class="min-w-0">
                          <p class="text-sm font-medium text-heading truncate">
                            {{ variantItem.product_name }} — {{ variantItem.name }}
                          </p>
                          <p class="text-xs text-ink-muted">
                            SKU: {{ variantItem.sku }} · Stok: {{ variantItem.stock }}
                            <span v-if="is_admin"> · {{ variantItem.store_name }}</span>
                          </p>
                        </div>
                      </div>

                      <div class="flex items-center gap-3 shrink-0">
                        <div class="text-right">
                          <p class="text-sm font-semibold text-heading">
                            {{ formatCurrency(variantItem.final_price) }}
                          </p>
                          <p
                            v-if="variantItem.discount_unit > 0"
                            class="text-xs text-ink-subtle line-through"
                          >
                            {{ formatCurrency(variantItem.price) }}
                          </p>
                        </div>
                        <Button
                          type="button"
                          variant="second"
                          size="md"
                          @click="addVariant(variantItem)"
                        >
                          Add
                        </Button>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Selected items -->
                <div
                  v-if="selectedItems.length === 0"
                  class="rounded-lg border border-dashed border-strong px-4 py-10 text-center text-xs text-ink-muted"
                >
                  Belum ada item ditambahkan. Cari varian produk di atas lalu klik Add.
                </div>

                <div v-else class="divide-y divide-subtle">
                  <div
                    v-for="(line, index) in selectedItems"
                    :key="line.product_variant_id"
                    class="flex flex-col gap-3 py-4 md:flex-row md:items-center md:justify-between"
                  >
                    <div class="flex items-center gap-3 min-w-0">
                      <div
                        class="h-16 w-16 shrink-0 overflow-hidden rounded-md border border-subtle bg-elevated"
                      >
                        <img
                          v-if="resolveImageUrl(line.image_path)"
                          :src="resolveImageUrl(line.image_path)"
                          :alt="line.product_name"
                          class="h-full w-full object-cover"
                        />
                        <div
                          v-else
                          class="flex h-full w-full items-center justify-center text-ink-subtle"
                        >
                          <Icon icon="lucide:image-off" class="h-4 w-4" />
                        </div>
                      </div>
                      <div class="min-w-0">
                        <p class="text-sm font-semibold text-heading truncate">
                          {{ line.product_name }}
                        </p>
                        <p class="text-xs text-ink-muted">
                          {{ line.name }}
                          <span v-if="line.color"> · {{ line.color }}</span>
                          <span v-if="line.size"> · {{ line.size }}</span>
                          · Stok: {{ line.stock }}
                        </p>
                        <div class="mt-1 flex items-center gap-2 text-xs">
                          <span
                            v-if="line.discount_unit > 0 && line.price > 0"
                            class="rounded bg-danger-solid px-1.5 py-0.5 font-semibold text-danger-ink"
                          >
                            -{{ Math.round((line.discount_unit / line.price) * 100) }}%
                          </span>
                          <span
                            v-if="line.discount_unit > 0"
                            class="text-ink-subtle line-through"
                          >
                            {{ formatCurrency(line.price) }}
                          </span>
                          <span class="font-medium text-ink">
                            {{ formatCurrency(line.final_price) }}
                          </span>
                        </div>
                      </div>
                    </div>

                    <div class="flex items-center justify-between gap-4 md:justify-end">
                      <div class="flex items-center rounded-lg border border-input bg-input">
                        <button
                          type="button"
                          class="px-2.5 py-1 text-sm text-ink-label hover:bg-hover"
                          @click="changeQty(index, -1)"
                        >
                          -
                        </button>
                        <input
                          v-model.number="line.qty"
                          type="number"
                          min="1"
                          :max="line.stock"
                          class="w-12 border-x border-input bg-input py-1 text-center text-sm text-ink focus:outline-none"
                          @change="clampQty(index)"
                        />
                        <button
                          type="button"
                          class="px-2.5 py-1 text-sm text-ink-label hover:bg-hover"
                          @click="changeQty(index, 1)"
                        >
                          +
                        </button>
                      </div>

                      <span class="w-24 text-right text-sm font-semibold text-heading">
                        {{ formatCurrency(line.final_price * line.qty) }}
                      </span>

                      <button
                        type="button"
                        class="text-ink-subtle hover:text-danger transition-colors"
                        @click="removeItem(index)"
                      >
                        <Icon icon="lucide:trash-2" class="h-4 w-4" />
                      </button>
                    </div>
                  </div>
                </div>

                <p v-if="form.errors.items" class="text-xs text-danger">
                  {{ form.errors.items }}
                </p>
              </section>

              <!-- Shipping method -->
              <section
                class="rounded-xl border border-strong bg-surface p-4 shadow-xs flex flex-col gap-4 md:p-6"
              >
                <div class="flex items-center gap-2">
                  <Icon icon="lucide:truck" class="h-4 w-4 text-ink" />
                  <h2 class="text-base font-semibold text-heading">
                    Shipping Method
                  </h2>
                </div>

                <div class="flex flex-col gap-3">
                  <label
                    v-for="method in shipping_methods"
                    :key="method.id"
                    class="flex items-center justify-between gap-4 rounded-lg border p-4 cursor-pointer transition-all"
                    :class="
                      form.shipping_method === method.id
                        ? 'border-primary ring-1 ring-primary'
                        : 'border-strong hover:border-focus'
                    "
                  >
                    <div class="flex items-center gap-3">
                      <input
                        v-model="form.shipping_method"
                        type="radio"
                        :value="method.id"
                        class="h-4 w-4 accent-primary"
                      />
                      <div>
                        <p class="text-sm font-semibold text-heading">
                          {{ method.name }}
                        </p>
                        <p class="text-xs text-ink-muted">
                          {{ method.description }}
                        </p>
                      </div>
                    </div>
                    <span
                      class="text-sm font-semibold"
                      :class="method.price === 0 ? 'text-success' : 'text-heading'"
                    >
                      {{ method.price === 0 ? "Free" : formatCurrency(method.price) }}
                    </span>
                  </label>
                </div>
              </section>

              <!-- Payment & status -->
              <section
                class="rounded-xl border border-strong bg-surface p-4 shadow-xs flex flex-col gap-4 md:p-6"
              >
                <div class="flex items-center gap-2">
                  <Icon
                    icon="lucide:credit-card"
                    class="h-4 w-4 text-ink"
                  />
                  <h2 class="text-base font-semibold text-heading">
                    Payment Method & Status
                  </h2>
                </div>

                <div class="grid grid-cols-1 gap-3 md:grid-cols-3">
                  <label
                    v-for="method in payment_methods"
                    :key="method.id"
                    class="flex flex-col gap-1 rounded-lg border p-4 cursor-pointer transition-all"
                    :class="
                      form.payment_method === method.id
                        ? 'border-primary ring-1 ring-primary'
                        : 'border-strong hover:border-focus'
                    "
                  >
                    <div class="flex items-center justify-between">
                      <input
                        v-model="form.payment_method"
                        type="radio"
                        :value="method.id"
                        class="h-4 w-4 accent-primary"
                      />
                      <Icon
                        v-if="form.payment_method === method.id"
                        icon="lucide:check-circle-2"
                        class="h-4 w-4 text-primary"
                      />
                    </div>
                    <p class="mt-2 text-sm font-semibold text-heading">
                      {{ method.name }}
                    </p>
                    <p class="text-xs text-ink-muted">
                      {{ method.description }}
                    </p>
                  </label>
                </div>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-ink-strong">
                      Payment Status
                    </label>
                    <div class="relative">
                      <select
                        v-model="form.payment_status"
                        class="w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                      >
                        <option
                          v-for="paymentStatus in payment_statuses"
                          :key="paymentStatus"
                          :value="paymentStatus"
                        >
                          {{ formatLabel(paymentStatus) }}
                        </option>
                      </select>
                      <Icon
                        icon="lucide:chevron-down"
                        class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                      />
                    </div>
                  </div>

                  <div class="flex flex-col gap-1.5">
                    <label class="text-sm font-medium text-ink-strong">
                      Checkout Status
                    </label>
                    <div class="relative">
                      <select
                        v-model="form.status"
                        class="w-full appearance-none rounded-lg border border-input bg-input px-3.5 py-2 pr-9 text-sm text-ink focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                      >
                        <option
                          v-for="checkoutStatus in checkout_statuses"
                          :key="checkoutStatus"
                          :value="checkoutStatus"
                        >
                          {{ formatLabel(checkoutStatus) }}
                        </option>
                      </select>
                      <Icon
                        icon="lucide:chevron-down"
                        class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-subtle"
                      />
                    </div>
                  </div>

                  <div class="flex flex-col gap-1.5 md:col-span-2">
                    <label class="text-sm font-medium text-ink-strong">
                      Notes (Opsional)
                    </label>
                    <textarea
                      v-model="form.notes"
                      rows="3"
                      placeholder="Catatan pesanan atau pengiriman..."
                      class="resize-none w-full rounded-lg border border-input bg-input px-3.5 py-2 text-sm text-ink placeholder-subtle focus:border-focus focus:outline-none focus:ring-1 focus:ring-focus"
                    />
                  </div>
                </div>
              </section>
            </div>

            <!-- Right column: summary -->
            <aside
              class="rounded-xl border border-strong bg-surface p-5 shadow-xs flex flex-col gap-4 lg:sticky lg:top-6"
            >
              <h2 class="text-lg font-bold text-heading">Checkout Summary</h2>

              <div class="flex flex-col gap-2.5 text-sm">
                <div class="flex items-center justify-between text-ink-secondary">
                  <span>Subtotal ({{ totalUnits }} unit)</span>
                  <span class="font-medium text-ink">
                    {{ formatCurrency(subtotalBeforeDiscount) }}
                  </span>
                </div>

                <div
                  v-if="productDiscountTotal > 0"
                  class="flex items-center justify-between text-success"
                >
                  <span>Item Discount Savings</span>
                  <span class="font-medium">
                    -{{ formatCurrency(productDiscountTotal) }}
                  </span>
                </div>

                <div class="flex items-center justify-between text-ink-secondary">
                  <span>Shipping ({{ formatLabel(form.shipping_method) }})</span>
                  <span class="font-medium text-ink">
                    {{ shippingCost === 0 ? "Free" : formatCurrency(shippingCost) }}
                  </span>
                </div>

                <div
                  class="mt-2 pt-3 border-t border-strong flex items-center justify-between"
                >
                  <span class="text-base font-bold text-heading">Total</span>
                  <span class="text-xl font-bold text-heading">
                    {{ formatCurrency(grandTotal) }}
                  </span>
                </div>
              </div>

              <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                <Button
                  href="/dashboard/checkouts"
                  variant="third"
                  size="md"
                  class="w-auto"
                >
                  Cancel
                </Button>
                <Button
                  type="submit"
                  variant="second"
                  size="md"
                  :loading="form.processing"
                  :disabled="selectedItems.length === 0"
                  class="w-auto"
                >
                  Create Checkout
                </Button>
              </div>

              <div class="flex flex-col gap-1.5 pt-2 border-t border-subtle text-xs text-ink-muted">
                <p>Harga, diskon, dan stok dihitung ulang secara atomik di server.</p>
              </div>
            </aside>
          </div>
        </form>
      </main>
    </div>
  </DashboardLayout>
</template>

<script setup>
import { ref, computed } from "vue";
import { Link, useForm } from "@inertiajs/vue3";
import { Icon } from "@iconify/vue";
import Swal from "sweetalert2";
import DashboardLayout from "../../Layouts/Dashboard/dashboard.vue";
import Button from "../../Components/button.vue";
import { formatCurrency } from "../../../formatCurrency.js";
import { resolveImageUrl } from "../../../resolveImageUrl.js";

// Props
const props = defineProps({
  users: {
    type: Array,
    default: () => [],
  },
  shipping_methods: {
    type: Array,
    default: () => [],
  },
  payment_methods: {
    type: Array,
    default: () => [],
  },
  payment_statuses: {
    type: Array,
    default: () => ["unpaid", "paid", "refunded"],
  },
  checkout_statuses: {
    type: Array,
    default: () => ["new", "processing", "shipped", "delivered"],
  },
  is_admin: {
    type: Boolean,
    default: false,
  },
});

// State
const userSearch = ref("");
const userOptions = ref([...props.users]);
const isSearchingUsers = ref(false);
let userSearchTimer = null;

const savedAddresses = ref([]);
const isLoadingAddresses = ref(false);

const variantSearch = ref("");
const variantResults = ref([]);
const isSearchingVariants = ref(false);
let variantSearchTimer = null;

const selectedItems = ref([]);

// Form
const form = useForm({
  user_id: "",
  user_address_id: "",
  recipient_name: "",
  recipient_phone: "",
  recipient_email: "",
  shipping_address: "",
  shipping_zip_code: "",
  shipping_label: "",
  shipping_method: props.shipping_methods?.[0]?.id ?? "regular",
  payment_method: props.payment_methods?.[0]?.id ?? "bank_transfer",
  payment_status: "unpaid",
  status: "new",
  notes: "",
  items: [],
});

// Totals
const totalUnits = computed(() =>
  selectedItems.value.reduce((sum, item) => sum + (Number(item.qty) || 0), 0),
);

const subtotalBeforeDiscount = computed(() =>
  selectedItems.value.reduce(
    (sum, item) => sum + Number(item.price || 0) * (Number(item.qty) || 0),
    0,
  ),
);

const productDiscountTotal = computed(() =>
  selectedItems.value.reduce(
    (sum, item) =>
      sum + Number(item.discount_unit || 0) * (Number(item.qty) || 0),
    0,
  ),
);

const shippingCost = computed(() => {
  const found = props.shipping_methods.find(
    (item) => item.id === form.shipping_method,
  );
  return Number(found?.price ?? 0);
});

const grandTotal = computed(() =>
  Math.max(
    0,
    subtotalBeforeDiscount.value -
      productDiscountTotal.value +
      shippingCost.value,
  ),
);

// Customer search
function handleUserSearch() {
  if (userSearchTimer) {
    clearTimeout(userSearchTimer);
  }
  userSearchTimer = setTimeout(async () => {
    const keyword = userSearch.value.trim();
    if (!keyword) {
      userOptions.value = [...props.users];
      return;
    }

    isSearchingUsers.value = true;
    try {
      const response = await fetch(
        `/dashboard/checkouts/search-users?q=${encodeURIComponent(keyword)}`,
        { headers: { Accept: "application/json" } },
      );
      if (!response.ok) return;
      const data = await response.json();
      const fetchedUsers = Array.isArray(data.users) ? data.users : [];
      const currentSelected = userOptions.value.find(
        (item) => item.id_user === form.user_id,
      );
      if (
        currentSelected &&
        !fetchedUsers.some((item) => item.id_user === form.user_id)
      ) {
        userOptions.value = [currentSelected, ...fetchedUsers];
      } else {
        userOptions.value = fetchedUsers;
      }
    } finally {
      isSearchingUsers.value = false;
    }
  }, 300);
}

async function handleCustomerChange() {
  const selectedUser = userOptions.value.find(
    (item) => item.id_user === form.user_id,
  );
  savedAddresses.value = [];
  form.user_address_id = "";

  if (!selectedUser) {
    return;
  }

  form.recipient_name = selectedUser.name ?? "";
  form.recipient_phone = selectedUser.number_phone ?? "";
  form.recipient_email = selectedUser.email ?? "";

  isLoadingAddresses.value = true;
  try {
    const response = await fetch(
      `/dashboard/checkouts/users/${encodeURIComponent(selectedUser.id_user)}/addresses`,
      { headers: { Accept: "application/json" } },
    );
    if (!response.ok) return;
    const data = await response.json();
    savedAddresses.value = Array.isArray(data.addresses) ? data.addresses : [];

    const primaryAddress =
      savedAddresses.value.find((item) => item.is_primary) ||
      savedAddresses.value[0];
    if (primaryAddress) {
      selectSavedAddress(primaryAddress);
    }
  } finally {
    isLoadingAddresses.value = false;
  }
}

function selectSavedAddress(addressItem) {
  form.user_address_id = addressItem.id_user_address;
  form.shipping_address = addressItem.address ?? "";
  form.shipping_zip_code = addressItem.zip_code ?? "";
  form.shipping_label = addressItem.label ?? "";
}

function clearSelectedAddress() {
  form.user_address_id = "";
}

// Variant search
function handleVariantSearch() {
  if (variantSearchTimer) {
    clearTimeout(variantSearchTimer);
  }
  variantSearchTimer = setTimeout(async () => {
    const keyword = variantSearch.value.trim();
    if (!keyword) {
      variantResults.value = [];
      return;
    }

    isSearchingVariants.value = true;
    try {
      const response = await fetch(
        `/dashboard/checkouts/search-variants?q=${encodeURIComponent(keyword)}`,
        { headers: { Accept: "application/json" } },
      );
      if (!response.ok) return;
      const data = await response.json();
      variantResults.value = Array.isArray(data.variants) ? data.variants : [];
    } finally {
      isSearchingVariants.value = false;
    }
  }, 300);
}

// Cart items
function addVariant(variantItem) {
  const existing = selectedItems.value.find(
    (item) => item.product_variant_id === variantItem.id_product_variant,
  );
  if (existing) {
    if (existing.qty < existing.stock) {
      existing.qty += 1;
    }
    return;
  }

  selectedItems.value.push({
    product_variant_id: variantItem.id_product_variant,
    product_name: variantItem.product_name,
    name: variantItem.name,
    color: variantItem.color,
    size: variantItem.size,
    stock: Number(variantItem.stock),
    price: Number(variantItem.price),
    discount_unit: Number(variantItem.discount_unit),
    final_price: Number(variantItem.final_price),
    image_path: variantItem.image_path,
    qty: 1,
  });
}

function changeQty(index, delta) {
  const item = selectedItems.value[index];
  if (!item) return;
  const nextQty = Number(item.qty) + delta;
  item.qty = Math.max(1, Math.min(item.stock, nextQty));
}

function clampQty(index) {
  const item = selectedItems.value[index];
  if (!item) return;
  const parsed = Number(item.qty) || 1;
  item.qty = Math.max(1, Math.min(item.stock, parsed));
}

async function removeItem(index) {
  const targetItem = selectedItems.value[index];
  if (!targetItem) return;

  const result = await Swal.fire({
    icon: "warning",
    title: "Remove Order Item?",
    text: `Remove ${targetItem.product_name} from this checkout order?`,
    showCancelButton: true,
    reverseButtons: true,
    confirmButtonText: "Yes, remove",
    cancelButtonText: "Cancel",
    buttonsStyling: false,
    customClass: {
      confirmButton:
        "rounded-lg bg-danger-solid px-4 py-2 text-sm font-medium text-danger-ink hover:bg-danger-solid-hover transition-colors cursor-pointer",
      cancelButton:
        "rounded-lg border border-strong bg-elevated px-4 py-2 text-sm font-medium text-ink-label hover:bg-hover transition-colors cursor-pointer",
    },
  });
  if (!result.isConfirmed) return;

  selectedItems.value.splice(index, 1);
}

// Formatter
function formatLabel(rawValue) {
  if (!rawValue) return "-";
  return String(rawValue)
    .replace(/_/g, " ")
    .replace(/\b\w/g, (char) => char.toUpperCase());
}

// Submit
function submitCheckout() {
  form.items = selectedItems.value.map((item) => ({
    product_variant_id: item.product_variant_id,
    qty: item.qty,
  }));
  form.post("/dashboard/checkouts/store");
}
</script>
